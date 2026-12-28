@php
    $statusIntroKey = 'shop::app.eu-withdrawal.emails.confirmation.intro-'.$withdrawal->status;
    $statusIntroKey = trans()->has($statusIntroKey) ? $statusIntroKey : 'shop::app.eu-withdrawal.emails.confirmation.intro';

    $titleKey = 'shop::app.eu-withdrawal.emails.confirmation.title-'.$withdrawal->status;
    $titleKey = trans()->has($titleKey) ? $titleKey : 'shop::app.eu-withdrawal.emails.confirmation.title';
@endphp

@component('shop::emails.layout')
    <div style="margin-bottom: 34px;">
        <span style="font-size: 22px;font-weight: 600;color: #121A26;">
            @lang($titleKey)
        </span> <br>

        <p style="font-size: 16px;color: #5E5E5E;line-height: 24px;">
            @lang('shop::app.emails.dear', ['customer_name' => $withdrawal->customer_email]), 👋
        </p>

        <p style="font-size: 16px;color: #5E5E5E;line-height: 24px;">
            @lang($statusIntroKey, [
                'order_id' => $withdrawal->order->increment_id ?? $withdrawal->order_id,
            ])
        </p>
    </div>

    <div style="font-size: 20px;font-weight: 600;color: #121A26;">
        @lang('shop::app.eu-withdrawal.emails.confirmation.summary')
    </div>

    <table
        cellpadding="0"
        cellspacing="0"
        border="0"
        style="width: 100%;margin-top: 20px;margin-bottom: 40px;border-collapse: collapse;"
    >
        <tr>
            <th
                scope="row"
                style="padding: 8px 12px 8px 0;font-size: 14px;font-weight: 600;color: #121A26;width: 180px;vertical-align: top;white-space: nowrap;text-align: left;"
            >
                @lang('shop::app.eu-withdrawal.emails.confirmation.reference')
            </th>

            <td style="padding: 8px 0;font-size: 14px;color: #384860;font-family: 'Courier New', monospace;">
                {{ $withdrawal->uuid }}
            </td>
        </tr>

        <tr>
            <th
                scope="row"
                style="padding: 8px 12px 8px 0;font-size: 14px;font-weight: 600;color: #121A26;width: 180px;vertical-align: top;white-space: nowrap;text-align: left;"
            >
                @lang('shop::app.eu-withdrawal.emails.confirmation.received-at')
            </th>

            <td style="padding: 8px 0;font-size: 14px;color: #384860;">
                {{ $withdrawal->received_at->copy()->setTimezone('UTC')->format('d M Y, H:i') }} UTC
            </td>
        </tr>

        <tr>
            <th
                scope="row"
                style="padding: 8px 12px 8px 0;font-size: 14px;font-weight: 600;color: #121A26;width: 180px;vertical-align: top;white-space: nowrap;text-align: left;"
            >
                @lang('shop::app.eu-withdrawal.emails.confirmation.order')
            </th>

            <td style="padding: 8px 0;font-size: 14px;color: #384860;">
                #{{ $withdrawal->order->increment_id ?? $withdrawal->order_id }}
            </td>
        </tr>

        <tr>
            <th
                scope="row"
                style="padding: 8px 12px 8px 0;font-size: 14px;font-weight: 600;color: #121A26;width: 180px;vertical-align: top;white-space: nowrap;text-align: left;"
            >
                @lang('shop::app.eu-withdrawal.emails.confirmation.email')
            </th>

            <td style="padding: 8px 0;font-size: 14px;color: #384860;">
                {{ $withdrawal->customer_email }}
            </td>
        </tr>

        @if ($withdrawal->reason_text)
            <tr>
                <th
                    scope="row"
                    style="padding: 8px 12px 8px 0;font-size: 14px;font-weight: 600;color: #121A26;width: 180px;vertical-align: top;white-space: nowrap;text-align: left;"
                >
                    @lang('shop::app.eu-withdrawal.emails.confirmation.reason')
                </th>

                <td style="padding: 8px 0;font-size: 14px;color: #384860;">
                    {{ $withdrawal->reason_text }}
                </td>
            </tr>
        @endif

        @if (
            $withdrawal->status === 'declined'
            && $withdrawal->declined_reason
        )
            <tr>
                <th
                    scope="row"
                    style="padding: 8px 12px 8px 0;font-size: 14px;font-weight: 600;color: #B91C1C;width: 180px;vertical-align: top;white-space: nowrap;text-align: left;"
                >
                    @lang('shop::app.eu-withdrawal.emails.confirmation.declined-reason')
                </th>
                
                <td style="padding: 8px 0;font-size: 14px;color: #B91C1C;">
                    {{ $withdrawal->declined_reason }}
                </td>
            </tr>
        @endif
    </table>

    <p style="font-size: 16px;color: #384860;line-height: 24px;margin-bottom: 24px;">
        @lang('shop::app.eu-withdrawal.emails.confirmation.refund-notice')
    </p>

    <p style="font-size: 13px;color: #8A94A6;line-height: 20px;margin-bottom: 0;">
        @lang('shop::app.eu-withdrawal.emails.confirmation.footer')
    </p>
@endcomponent
