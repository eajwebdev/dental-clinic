<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:20px 0;border-top:1px solid #C5CFB6">
    @foreach ($rows as $label => $value)
        @if (filled($value))
            <tr>
                <td style="padding:10px 12px 10px 0;border-bottom:1px solid #C5CFB6;color:#62625B;font-size:14px;vertical-align:top;width:110px">{{ $label }}</td>
                <td style="padding:10px 0;border-bottom:1px solid #C5CFB6;font-weight:bold">{{ $value }}</td>
            </tr>
        @endif
    @endforeach
</table>
