<?php

namespace Webkul\Admin\Http\Controllers\Settings\DataTransfer;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Webkul\Admin\DataGrids\Settings\DataTransfer\ImportDataGrid;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\DataTransfer\Helpers\Import;
use Webkul\DataTransfer\Repositories\ImportRepository;
use ZipArchive;

class ImportController extends Controller
{
    /**
     * Largest images archive accepted, in KB (100 MB).
     */
    protected const MAX_IMAGES_ARCHIVE_SIZE = 102400;

    /**
     * The most files an images archive may carry.
     */
    protected const MAX_IMAGES_ARCHIVE_ENTRIES = 5000;

    /**
     * The extensions an images archive may carry, since the importer reads nothing else from it.
     */
    protected const IMAGE_ARCHIVE_EXTENSIONS = ['bmp', 'gif', 'jpeg', 'jpg', 'png', 'webp'];

    /**
     * The largest the files in an images archive may come to once unpacked, in bytes.
     */
    protected const MAX_IMAGES_ARCHIVE_UNPACKED_SIZE = 1073741824;

    /**
     * Supported formats.
     */
    protected array $supportedFormats = ['csv', 'xls', 'xlsx', 'xml'];

    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected ImportRepository $importRepository,
        protected Import $importHelper
    ) {}

    /**
     * Display a listing of the resource.
     *
     * @return View|JsonResponse|BinaryFileResponse
     */
    public function index()
    {
        if (request()->ajax()) {
            return datagrid(ImportDataGrid::class)->process();
        }

        return view('admin::settings.data-transfer.imports.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return View
     */
    public function create()
    {
        return view('admin::settings.data-transfer.imports.create', [
            'supportedFormats' => $this->supportedFormats,
        ]);
    }

    /**
     * Store a newly created import and its files under its own `imports/{id}` folder.
     * The record is created first to own that folder, and is rolled back if storing the files fails.
     *
     * @return RedirectResponse
     */
    public function store()
    {
        $importers = implode(',', array_keys(config('importers')));

        $supportedFormats = implode(',', $this->supportedFormats);

        $this->validate(request(), array_merge([
            'type' => 'required|in:'.$importers,
            'action' => 'required|in:append,delete',
            'validation_strategy' => 'required|in:stop-on-errors,skip-errors',
            'allowed_errors' => 'required|integer|min:0',
            'field_separator' => 'required|max:255',
            'file' => 'required|file|extensions:'.$supportedFormats.'|mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/xml,application/xml',
        ], $this->imageRules(request()->input('type'))));

        Event::dispatch('data_transfer.imports.create.before');

        $data = request()->only([
            'type',
            'action',
            'process_in_queue',
            'validation_strategy',
            'validation_strategy',
            'allowed_errors',
            'field_separator',
        ]);

        $data['process_in_queue'] = request()->boolean('process_in_queue');

        $data = array_merge($data, $this->imageSourceData(request()->input('type')));

        $import = $this->importRepository->create(array_merge($data, ['file_path' => '']));

        try {
            $import = $this->importRepository->update(
                $this->storeImportFiles(request(), $import->id),
                $import->id
            );
        } catch (\Throwable $e) {
            $this->purgeImportFiles($import->id);

            $this->importRepository->delete($import->id);

            throw $e;
        }

        Event::dispatch('data_transfer.imports.create.after', $import);

        session()->flash('success', trans('admin::app.settings.data-transfer.imports.create-success'));

        return redirect()->route('admin.settings.data_transfer.imports.import', $import->id);
    }

    /**
     * Show the form for editing a new resource.
     *
     * @return View
     */
    public function edit(int $id)
    {
        $import = $this->importRepository->findOrFail($id);

        return view('admin::settings.data-transfer.imports.edit', [
            'import' => $import,
            'supportedFormats' => $this->supportedFormats,
            'uploadedImagesCount' => $this->countUploadedImages($import->id),
        ]);
    }

    /**
     * Update an import, resetting it to pending.
     * Files generated from the old source are dropped, or a re-validation would resume part-way in.
     *
     * @return RedirectResponse
     */
    public function update(int $id)
    {
        $importers = implode(',', array_keys(config('importers')));

        $supportedFormats = implode(',', $this->supportedFormats);

        $import = $this->importRepository->findOrFail($id);

        $this->validate(request(), array_merge([
            'type' => 'required|in:'.$importers,
            'action' => 'required|in:append,delete',
            'validation_strategy' => 'required|in:stop-on-errors,skip-errors',
            'allowed_errors' => 'required|integer|min:0',
            'field_separator' => 'required|max:255',
            'file' => 'nullable|file|extensions:'.$supportedFormats.'|mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/xml,application/xml',
        ], $this->imageRules(request()->input('type'), $id)));

        Event::dispatch('data_transfer.imports.update.before');

        $data = array_merge(
            request()->only([
                'type',
                'action',
                'process_in_queue',
                'validation_strategy',
                'validation_strategy',
                'allowed_errors',
                'field_separator',
            ]),
            $this->imageSourceData(request()->input('type')),
            [
                'state' => 'pending',
                'processed_rows_count' => 0,
                'invalid_rows_count' => 0,
                'errors_count' => 0,
                'errors' => null,
                'error_file_path' => null,
                'started_at' => null,
                'completed_at' => null,
                'summary' => null,
            ]
        );

        $data['process_in_queue'] = request()->boolean('process_in_queue');

        $this->purgeProcessedFiles($import->id);

        if (request()->file('file')?->isValid()) {
            Storage::disk('private')->delete($import->file_path);
        }

        $data = array_merge($data, $this->storeImportFiles(request(), $import->id));

        $import = $this->importRepository->update($data, $import->id);

        Event::dispatch('data_transfer.imports.update.after', $import);

        session()->flash('success', trans('admin::app.settings.data-transfer.imports.update-success'));

        return redirect()->route('admin.settings.data_transfer.imports.import', $import->id);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return JsonResponse
     */
    public function destroy($id)
    {
        $import = $this->importRepository->findOrFail($id);

        try {
            $this->purgeImportFiles($import->id);

            $this->importRepository->delete($id);

            return new JsonResponse([
                'message' => trans('admin::app.settings.data-transfer.imports.delete-success'),
            ]);
        } catch (\Exception) {
        }

        return response()->json([
            'message' => trans('admin::app.settings.data-transfer.imports.delete-failed'),
        ], 500);
    }

    /**
     * Show the import's progress, with the steps its importer actually walks through.
     * Linking and indexing depend on the type imported, so the importer decides them, not the view.
     *
     * @return View
     */
    public function import(int $id)
    {
        $import = $this->importRepository->findOrFail($id);

        $isValid = $this->importHelper
            ->setImport($import)
            ->isValid();

        if ($import->state == Import::STATE_LINKING) {
            if ($this->importHelper->isIndexingRequired()) {
                $state = Import::STATE_INDEXING;
            } else {
                $state = Import::STATE_COMPLETED;
            }
        } elseif ($import->state == Import::STATE_INDEXING) {
            $state = Import::STATE_COMPLETED;
        } else {
            $state = Import::STATE_COMPLETED;
        }

        $stats = $this->importHelper->stats($state);

        $hasImagePhase = $this->importHelper->hasImagePhase();

        $hasLinkPhase = $this->importHelper->isLinkingRequired();

        $hasIndexPhase = $this->importHelper->isIndexingRequired();

        $import->unsetRelations();

        return view('admin::settings.data-transfer.imports.import', compact(
            'import',
            'isValid',
            'stats',
            'hasImagePhase',
            'hasLinkPhase',
            'hasIndexPhase'
        ));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function validateImport(int $id): JsonResponse
    {
        $import = $this->importRepository->findOrFail($id);

        return $this->attempt(function () use ($import): JsonResponse {
            $isValid = $this->importHelper
                ->setImport($import)
                ->validate();

            return new JsonResponse([
                'is_valid' => $isValid,
                'import' => $this->importHelper->getImport()->unsetRelations(),
            ]);
        });
    }

    /**
     * Validate the next window of the source file and return progress.
     * A file too large for one request is validated in windows, each resuming where the last left off.
     */
    public function validateChunk(int $id): JsonResponse
    {
        $import = $this->importRepository->findOrFail($id);

        return $this->attempt(fn (): JsonResponse => new JsonResponse(
            $this->importHelper->setImport($import)->validateChunk()
        ));
    }

    /**
     * Dispatch validation as a parallel queue batch and return the row total.
     * The browser polls validateStatus, and the fragments are merged once the batch completes.
     */
    public function validateQueued(int $id): JsonResponse
    {
        $import = $this->importRepository->findOrFail($id);

        return $this->attempt(fn (): JsonResponse => new JsonResponse([
            'total' => $this->importHelper->setImport($import)->queueValidation(),
        ]));
    }

    /**
     * Progress of the queued validation. Once done, returns the finalised import
     * and its verdict so the browser can move on.
     */
    public function validateStatus(int $id): JsonResponse
    {
        $import = $this->importRepository->findOrFail($id);

        return $this->attempt(function () use ($import): JsonResponse {
            $this->importHelper->setImport($import);

            $progress = $this->importHelper->queuedValidationProgress();

            if ($progress['done']) {
                $progress['is_valid'] = $this->importHelper->isValid();

                $progress['import'] = $this->importHelper->getImport()->unsetRelations();
            }

            return new JsonResponse($progress);
        });
    }

    /**
     * Fetch the next wave of the import's remote images, as a phase of its own
     * before any row is written, and return progress.
     */
    public function downloadImages(int $id): JsonResponse
    {
        $import = $this->importRepository->findOrFail($id);

        return $this->attempt(fn (): JsonResponse => new JsonResponse(
            $this->importHelper->setImport($import)->downloadImages()
        ));
    }

    /**
     * Dispatch the image download as a parallel queue batch and return the image total.
     * The browser polls downloadImagesStatus while the workers fetch the images.
     */
    public function downloadImagesQueued(int $id): JsonResponse
    {
        $import = $this->importRepository->findOrFail($id);

        return $this->attempt(fn (): JsonResponse => new JsonResponse([
            'total' => $this->importHelper->setImport($import)->queueImageDownload(),
        ]));
    }

    /**
     * Progress of the queued image download.
     */
    public function downloadImagesStatus(int $id): JsonResponse
    {
        $import = $this->importRepository->findOrFail($id);

        return $this->attempt(fn (): JsonResponse => new JsonResponse(
            $this->importHelper->setImport($import)->queuedImageProgress()
        ));
    }

    /**
     * Start the import: a queued one dispatches every batch, any other imports the next pending batch.
     * A queued import claims its dispatch first, as a reload or a second click would run the chain again.
     */
    public function start(int $id): JsonResponse
    {
        $import = $this->importRepository->findOrFail($id);

        if (! $import->processed_rows_count) {
            return new JsonResponse([
                'message' => trans('admin::app.settings.data-transfer.imports.nothing-to-import'),
            ], 400);
        }

        $this->importHelper->setImport($import);

        if (! $this->importHelper->isValid()) {
            return new JsonResponse([
                'message' => trans('admin::app.settings.data-transfer.imports.not-valid'),
            ], 400);
        }

        if (
            $import->process_in_queue
            && config('queue.default') == 'sync'
        ) {
            return new JsonResponse([
                'message' => trans('admin::app.settings.data-transfer.imports.setup-queue-error'),
            ], 400);
        }

        if ($import->process_in_queue) {
            try {
                if ($this->importHelper->claimForProcessing()) {
                    $this->importHelper->start();
                }
            } catch (\Throwable $e) {
                report($e);

                return new JsonResponse([
                    'message' => trans('admin::app.settings.data-transfer.imports.processing-failed'),
                ], 400);
            }

            return new JsonResponse([
                'stats' => $this->importHelper->stats(Import::STATE_PROCESSED),
                'import' => $this->importHelper->getImport()->unsetRelations(),
            ]);
        }

        if ($import->state == Import::STATE_VALIDATED) {
            $this->importHelper->started();
        }

        $importBatch = $import->batches->where('state', Import::STATE_PENDING)->first();

        if ($importBatch) {
            try {
                $this->importHelper->start($importBatch);
            } catch (\Throwable $e) {
                report($e);

                return new JsonResponse([
                    'message' => trans('admin::app.settings.data-transfer.imports.processing-failed'),
                ], 400);
            }
        } else {
            if ($this->importHelper->isLinkingRequired()) {
                $this->importHelper->linking();
            } elseif ($this->importHelper->isIndexingRequired()) {
                $this->importHelper->indexing();
            } else {
                $this->importHelper->completed();
            }
        }

        return new JsonResponse([
            'stats' => $this->importHelper->stats(Import::STATE_PROCESSED),
            'import' => $this->importHelper->getImport()->unsetRelations(),
        ]);
    }

    /**
     * Start linking the imported batches.
     */
    public function link(int $id): JsonResponse
    {
        $import = $this->importRepository->findOrFail($id);

        if (! $import->processed_rows_count) {
            return new JsonResponse([
                'message' => trans('admin::app.settings.data-transfer.imports.nothing-to-import'),
            ], 400);
        }

        $this->importHelper->setImport($import);

        if (! $this->importHelper->isValid()) {
            return new JsonResponse([
                'message' => trans('admin::app.settings.data-transfer.imports.not-valid'),
            ], 400);
        }

        if ($import->state == Import::STATE_PROCESSED) {
            $this->importHelper->linking();
        }

        $importBatch = $import->batches->where('state', Import::STATE_PROCESSED)->first();

        if ($importBatch) {
            try {
                $this->importHelper->link($importBatch);
            } catch (\Throwable $e) {
                report($e);

                return new JsonResponse([
                    'message' => trans('admin::app.settings.data-transfer.imports.processing-failed'),
                ], 400);
            }
        } else {
            if ($this->importHelper->isIndexingRequired()) {
                $this->importHelper->indexing();
            } else {
                $this->importHelper->completed();
            }
        }

        return new JsonResponse([
            'stats' => $this->importHelper->stats(Import::STATE_LINKED),
            'import' => $this->importHelper->getImport()->unsetRelations(),
        ]);
    }

    /**
     * Start indexing the imported batches.
     */
    public function indexData(int $id): JsonResponse
    {
        $import = $this->importRepository->findOrFail($id);

        if (! $import->processed_rows_count) {
            return new JsonResponse([
                'message' => trans('admin::app.settings.data-transfer.imports.nothing-to-import'),
            ], 400);
        }

        $this->importHelper->setImport($import);

        if (! $this->importHelper->isValid()) {
            return new JsonResponse([
                'message' => trans('admin::app.settings.data-transfer.imports.not-valid'),
            ], 400);
        }

        if ($import->state == Import::STATE_LINKED) {
            $this->importHelper->indexing();
        }

        $importBatch = $import->batches->where('state', Import::STATE_LINKED)->first();

        if ($importBatch) {
            try {
                $this->importHelper->index($importBatch);
            } catch (\Throwable $e) {
                report($e);

                return new JsonResponse([
                    'message' => trans('admin::app.settings.data-transfer.imports.processing-failed'),
                ], 400);
            }
        } else {
            $this->importHelper->completed();
        }

        return new JsonResponse([
            'stats' => $this->importHelper->stats(Import::STATE_INDEXED),
            'import' => $this->importHelper->getImport()->unsetRelations(),
        ]);
    }

    /**
     * Returns import stats.
     */
    public function stats(int $id, string $state = Import::STATE_PROCESSED): JsonResponse
    {
        $import = $this->importRepository->findOrFail($id);

        $stats = $this->importHelper
            ->setImport($import)
            ->stats($state);

        return new JsonResponse([
            'stats' => $stats,
            'import' => $this->importHelper->getImport()->unsetRelations(),
        ]);
    }

    /**
     * Download sample file.
     */
    public function downloadSample(string $type, string $format)
    {
        $samplePath = config("importers.{$type}.sample_paths.{$format}");

        return Storage::download($samplePath);
    }

    /**
     * Download the sample images archive of an importer that has one.
     * It holds exactly the files the sample sheet's `images` column names, so the two import cleanly.
     */
    public function downloadSampleImagesZip(string $type = 'products')
    {
        $samplePath = config("importers.{$type}.sample_images_zip_path");

        abort_if(
            empty($samplePath) || ! Storage::exists($samplePath),
            404
        );

        return Storage::download($samplePath);
    }

    /**
     * Download import file.
     */
    public function download(int $id)
    {
        $import = $this->importRepository->findOrFail($id);

        return Storage::disk('private')->download($import->file_path);
    }

    /**
     * Download import error report.
     */
    public function downloadErrorReport(int $id)
    {
        $import = $this->importRepository->findOrFail($id);

        if (! $import->error_file_path) {
            abort(404);
        }

        return Storage::disk('private')->download($import->error_file_path);
    }

    /**
     * Run a step of an import, answering with something the merchant can act on if it fails.
     * A failure can carry internal detail such as a storage path, so that goes to the log, not the screen.
     */
    protected function attempt(callable $step): JsonResponse
    {
        try {
            return $step();
        } catch (\Throwable $e) {
            report($e);

            return new JsonResponse([
                'message' => trans('admin::app.settings.data-transfer.imports.processing-failed'),
            ], 400);
        }
    }

    /**
     * Validation rules for the image fields, or none for an import that has no images.
     * An archive already unpacked for this import counts, so editing the form needs no second upload.
     *
     * @return array<string, string>
     */
    protected function imageRules(?string $type, ?int $importId = null): array
    {
        if (! Import::typeSupportsImages($type)) {
            return [];
        }

        $archiveRequired = $importId && $this->countUploadedImages($importId)
            ? ''
            : 'required_if:image_source,'.Import::IMAGE_SOURCE_UPLOAD.'|';

        return [
            'image_source' => 'nullable|in:url,upload,directory',
            'upload_images' => $archiveRequired.'nullable|file|mimes:zip|max:'.$this->maxUploadSize(),
            'images_directory_path' => 'required_if:image_source,'.Import::IMAGE_SOURCE_DIRECTORY.'|nullable|string',
        ];
    }

    /**
     * The image columns to save, or none at all for an import that has no images.
     * They are left out rather than nulled, because `image_source` is not nullable.
     *
     * @return array<string, mixed>
     */
    protected function imageSourceData(?string $type): array
    {
        if (! Import::typeSupportsImages($type)) {
            return [];
        }

        return [
            'image_source' => request()->input('image_source', Import::IMAGE_SOURCE_DIRECTORY),
            'images_directory_path' => request()->input('images_directory_path'),
        ];
    }

    /**
     * Store the files that arrived with an import under `imports/{id}` and return the columns they set.
     * A new archive is unpacked into an emptied directory; `images_directory_path` keeps the typed path.
     */
    protected function storeImportFiles(Request $request, int $importId): array
    {
        $data = [];

        if ($request->file('file')?->isValid()) {
            $data['file_path'] = $this->storeSourceFile($request->file('file'), $importId);
        }

        if (
            $request->input('image_source') == Import::IMAGE_SOURCE_UPLOAD
            && $request->file('upload_images')?->isValid()
        ) {
            $this->purgeImportImages($importId);

            $this->storeImagesArchive($request->file('upload_images'), $importId);

            $data['images_archive_name'] = $request->file('upload_images')->getClientOriginalName();
        }

        return $data;
    }

    /**
     * How many images an import currently has unpacked, so the edit form can say
     * that an archive was already uploaded rather than showing an empty field.
     */
    protected function countUploadedImages(int $importId): int
    {
        return count(Storage::disk('private')->files('imports/'.$importId.'/images'));
    }

    /**
     * Store the uploaded source file under the import's folder, keeping its original name.
     * Generated files live in a sibling `processed/` folder, so the name never collides with them.
     */
    protected function storeSourceFile(UploadedFile $file, int $importId): string
    {
        return $file->storeAs(
            'imports/'.$importId,
            basename($file->getClientOriginalName()),
            'private'
        );
    }

    /**
     * Unpack the entries of an images archive that are actually images, one by one.
     */
    protected function extractImages(ZipArchive $zip, $disk, string $directory): void
    {
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);

            if (! $this->isExtractableImage($name)) {
                continue;
            }

            $stream = $zip->getStream($name);

            if (! is_resource($stream)) {
                continue;
            }

            $disk->writeStream($directory.'/'.$name, $stream);

            fclose($stream);
        }
    }

    /**
     * Whether an archive entry is an image the importer may read, named somewhere it may write.
     */
    protected function isExtractableImage(string|false $name): bool
    {
        if (
            ! $name
            || str_ends_with($name, '/')
            || str_contains($name, '..')
            || str_contains($name, '\\')
            || str_starts_with($name, '/')
        ) {
            return false;
        }

        return in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::IMAGE_ARCHIVE_EXTENSIONS, true);
    }

    /**
     * Whether an images archive stays within the file count and unpacked size an import allows.
     */
    protected function archiveUnpacksWithinLimits(ZipArchive $zip): bool
    {
        if ($zip->numFiles > self::MAX_IMAGES_ARCHIVE_ENTRIES) {
            return false;
        }

        $unpackedSize = 0;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $unpackedSize += $zip->statIndex($index)['size'] ?? 0;

            if ($unpackedSize > self::MAX_IMAGES_ARCHIVE_UNPACKED_SIZE) {
                return false;
            }
        }

        return true;
    }

    /**
     * Unpack an uploaded images archive into the import's folder and return the directory to read from.
     * The archive is deleted once unpacked, so only images are left in that directory.
     */
    protected function storeImagesArchive(UploadedFile $file, int $importId): string
    {
        $disk = Storage::disk('private');

        $directory = 'imports/'.$importId.'/images';

        $archivePath = $file->storeAs($directory, $file->getClientOriginalName(), 'private');

        $zip = new ZipArchive;

        if ($zip->open($disk->path($archivePath)) === true) {
            if ($this->archiveUnpacksWithinLimits($zip)) {
                $this->extractImages($zip, $disk, $directory);
            }

            $zip->close();
        }

        $disk->delete($archivePath);

        return $directory;
    }

    /**
     * The largest images archive that may be uploaded, in KB.
     * It lets validation refuse an oversized upload; PHP's own, usually lower, limits still apply.
     */
    protected function maxUploadSize(): int
    {
        return self::MAX_IMAGES_ARCHIVE_SIZE;
    }

    /**
     * Remove everything an import owns, all of which lives under `imports/{id}` on the private disk.
     */
    protected function purgeImportFiles(int $importId): void
    {
        Storage::disk('private')->deleteDirectory('imports/'.$importId);
    }

    /**
     * Drop only what was generated from the source file, leaving the source and
     * any uploaded images in place.
     */
    protected function purgeProcessedFiles(int $importId): void
    {
        Storage::disk('private')->deleteDirectory('imports/'.$importId.'/processed');
    }

    /**
     * Drop an import's unpacked images.
     */
    protected function purgeImportImages(int $importId): void
    {
        Storage::disk('private')->deleteDirectory('imports/'.$importId.'/images');
    }
}
