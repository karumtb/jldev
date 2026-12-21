
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Request Update</title>
</head>

<body style="margin:0;padding:0;background:#eef1f5;font-family:Arial,Helvetica,sans-serif;color:#253044;">

<table width="100%" cellpadding="0" cellspacing="0" border="0"
    style="background:#eef1f5;padding:30px 12px;">

<tr>
<td align="center">

<table width="680" cellpadding="0" cellspacing="0" border="0"
    style="max-width:680px;width:100%;background:#ffffff;border-radius:8px;overflow:hidden;">

    <!-- HEADER -->
    <tr>
        <td style="background:#202b3c;padding:32px 30px;text-align:center;">

            <h1 style="margin:0;color:#ffffff;font-size:25px;font-weight:700;">
                Request Status Update
            </h1>

            <p style="margin:12px 0 0;color:#dce3ec;font-size:14px;">
                Your product request has been updated.
            </p>

        </td>
    </tr>

    <!-- MAIN CONTENT -->
    <tr>
        <td style="padding:30px;">

            <p style="font-size:15px;margin:0 0 15px;">
                Hello <strong>{{ $order->customer->name ?? 'Customer' }}</strong>,
            </p>

            <p style="font-size:14px;line-height:23px;color:#647084;margin:0 0 25px;">
                Thank you for choosing us. Our team has updated the status
                of your product request. Please find the latest information below.
            </p>

            <!-- REQUEST SUMMARY -->
            <table width="100%" cellpadding="12" cellspacing="0"
                style="background:#f7f9fc;border:1px solid #e3e8ef;border-radius:5px;">

                <tr>
                    <td width="50%">
                        <span style="font-size:11px;color:#8993a2;">
                            REQUEST NUMBER
                        </span>

                        <div style="font-size:14px;font-weight:bold;margin-top:6px;">
                            {{ $order->order_number }}
                        </div>
                    </td>

                    <td width="50%">
                        <span style="font-size:11px;color:#8993a2;">
                            REQUEST DATE
                        </span>

                        <div style="font-size:14px;font-weight:bold;margin-top:6px;">
                            {{ $order->created_at->format('d M Y') }}
                        </div>
                    </td>
                </tr>

            </table>

            <!-- STATUS -->
            <h3 style="font-size:17px;color:#202b3c;margin:28px 0 14px;">
                Current Request Status
            </h3>

            <table width="100%" cellpadding="15" cellspacing="0"
                style="background:#f7f9fc;border:1px solid #e3e8ef;">

                <tr>
                    <td width="50%">
                        <div style="font-size:11px;color:#8993a2;margin-bottom:8px;">
                            PREVIOUS STATUS
                        </div>

                        <span style="font-size:14px;color:#647084;font-weight:bold;">
                            {{ ucfirst($oldStatus) }}
                        </span>
                    </td>

                    <td width="50%">
                        <div style="font-size:11px;color:#8993a2;margin-bottom:8px;">
                            UPDATED STATUS
                        </div>

                        <span style="display:inline-block;background:#e4f4eb;color:#197344;padding:7px 13px;border-radius:4px;font-size:13px;font-weight:bold;">
                            {{ ucfirst($newStatus) }}
                        </span>
                    </td>
                </tr>

            </table>

            <!-- PRODUCTS -->
            <h3 style="font-size:18px;color:#202b3c;margin:30px 0 15px;">
                Requested Products
            </h3>

            @foreach($order->details as $detail)

                @php
                    $product = $detail->product;

                    $productImage = $product->featured_image_preview ?? null;

                    $attributes = $detail->attributes ?? [];

                    if (is_string($attributes)) {
                        $attributes = json_decode($attributes, true) ?: [];
                    }
                @endphp

                <!-- PRODUCT CARD -->
                <table width="100%" cellpadding="0" cellspacing="0"
                    style="border:1px solid #e3e8ef;margin-bottom:18px;border-collapse:collapse;">

                    <!-- PRODUCT TITLE -->
                    <tr>
                        <td colspan="2"
                            style="padding:14px 16px;background:#f5f7fa;border-bottom:1px solid #e3e8ef;">

                            <strong style="font-size:15px;color:#202b3c;">
                                {{ $product->name ?? 'Product unavailable' }}
                            </strong>

                        </td>
                    </tr>

                    <!-- IMAGE AND DETAILS -->
                    <tr>

                        <!-- PRODUCT IMAGE -->
                        <td width="155" valign="top"
                            style="padding:15px;text-align:center;">

                            @if($productImage)

                                <img
                                    src="{{ $productImage }}"
                                    alt="{{ $product->name ?? 'Product Image' }}"
                                    width="125"
                                    height="125"
                                    style="display:block;width:125px;height:125px;object-fit:contain;background:#ffffff;border:1px solid #e5e8ed;border-radius:4px;margin:0 auto;"
                                >

                            @else

                                <div style="width:125px;height:125px;background:#f1f3f6;border:1px solid #e5e8ed;text-align:center;line-height:125px;font-size:12px;color:#8a94a3;">
                                    Image unavailable
                                </div>

                            @endif

                        </td>

                        <!-- PRODUCT INFORMATION -->
                        <td valign="top" style="padding:17px 15px 15px 0;">

                            <table width="100%" cellpadding="0" cellspacing="0">

                                <tr>
                                    <td style="padding-bottom:12px;">
                                        <span style="font-size:12px;color:#8993a2;">
                                            QUANTITY
                                        </span>

                                        <div style="font-size:15px;font-weight:bold;color:#202b3c;margin-top:5px;">
                                            {{ $detail->quantity }}
                                        </div>
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding-bottom:8px;">
                                        <strong style="font-size:12px;color:#526074;">
                                            SELECTED SPECIFICATIONS
                                        </strong>
                                    </td>
                                </tr>

                                @if(!empty($attributes))

                                    @foreach($attributes as $attribute)

                                        <tr>
                                            <td style="padding:5px 0;border-bottom:1px solid #f0f2f5;">

                                                <span style="font-size:12px;color:#788496;">
                                                    {{ $attribute['attribute'] ?? 'Attribute' }}
                                                </span>

                                                <strong style="font-size:12px;color:#303b4d;">
                                                    : {{ $attribute['value'] ?? 'N/A' }}
                                                </strong>

                                            </td>
                                        </tr>

                                    @endforeach

                                @else

                                    <tr>
                                        <td style="font-size:12px;color:#8993a2;">
                                            No specifications selected.
                                        </td>
                                    </tr>

                                @endif

                            </table>

                        </td>

                    </tr>

                    <!-- PRODUCT NOTES -->
                    @if($detail->notes)

                        <tr>
                            <td colspan="2"
                                style="padding:12px 15px;background:#fafbfc;border-top:1px solid #e3e8ef;">

                                <strong style="font-size:12px;color:#526074;">
                                    Additional Notes:
                                </strong>

                                <span style="font-size:12px;color:#647084;">
                                    {{ $detail->notes }}
                                </span>

                            </td>
                        </tr>

                    @endif

                </table>

            @endforeach

            <!-- CUSTOMER MESSAGE -->
            @if($order->message)

                <h3 style="font-size:16px;color:#202b3c;margin:25px 0 12px;">
                    Your Message
                </h3>

                <div style="padding:15px;background:#f7f9fc;border-left:3px solid #202b3c;font-size:13px;line-height:22px;color:#647084;">
                    {{ $order->message }}
                </div>

            @endif

            <!-- CLOSING -->
            <table width="100%" cellpadding="0" cellspacing="0"
                style="margin-top:28px;">

                <tr>
                    <td style="padding:18px;background:#f3f7f5;border-left:4px solid #1f7a4d;">

                        <p style="margin:0;font-size:13px;line-height:22px;color:#526074;">
                            Our team is committed to assisting you with your
                            requirements. If you have any questions regarding
                            this request, please contact our support team.
                        </p>

                    </td>
                </tr>

            </table>

            <p style="font-size:14px;margin:25px 0 8px;">
                Thank you for your business!
            </p>

            <p style="font-size:13px;line-height:21px;color:#647084;margin:0;">
                Best Regards,<br>
                <strong>Customer Support Team</strong>
            </p>

        </td>
    </tr>

    <!-- FOOTER -->
    <tr>
        <td style="background:#202b3c;padding:22px 25px;text-align:center;">

            <p style="margin:0;color:#ffffff;font-size:13px;font-weight:bold;">
                Thank You for Choosing Us
            </p>

            <p style="margin:10px 0 0;color:#bdc7d5;font-size:11px;line-height:18px;">
                This is an automatically generated email.
                Please do not reply directly to this message.
            </p>

        </td>
    </tr>

</table>

</td>
</tr>

</table>

</body>
</html>
