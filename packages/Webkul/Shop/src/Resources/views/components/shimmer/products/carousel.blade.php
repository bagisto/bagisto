<div class="container mt-20 max-lg:px-8 max-md:mt-8 max-sm:mt-7 max-sm:px-4!">
    <div class="flex items-center justify-between">
        <div class="shimmer h-8 w-50 max-sm:h-7"></div>

        <div class="flex items-center justify-between gap-8 max-lg:hidden">
            <span
                class="shimmer inline-block h-6 w-6"
                role="presentation"
            ></span>

            <span
                class="shimmer inline-block h-6 w-6 max-sm:hidden"
                role="presentation"
            ></span>
        </div>

        <div class="shimmer h-7 w-24 max-sm:h-5 max-sm:w-17 lg:hidden"></div>
    </div>

    <div class="scrollbar-hide mt-10 flex gap-8 overflow-auto pb-2.5 max-md:mt-5 max-sm:gap-4">
        <x-shop::shimmer.products.cards.grid
            class="min-w-72.75 max-md:h-fit max-md:min-w-56 max-sm:min-w-48"
            :count="4"
        />
    </div>

    @if ($navigationLink)
        <a
            href="{{ $navigationLink }}"
            class="shimmer mx-auto mt-16 block h-12 w-[150.172px] rounded-2xl max-md:hidden"
            aria-label="Show more products"
        ></a>
    @endif
</div>
