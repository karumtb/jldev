
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Request Confirmation</title>
</head>

<body style="margin:0;padding:0;background:#f3f5f7;font-family:Arial,Helvetica,sans-serif;color:#333;">

    <table width="100%" cellpadding="0" cellspacing="0" border="0"
        style="background:#f3f5f7;padding:30px 10px;">

        <tr>
            <td align="center">

                <table width="700" cellpadding="0" cellspacing="0" border="0"
                    style="max-width:700px;width:100%;background:#ffffff;border:1px solid #e5e7eb;">

                    <!-- HEADER -->
                    <tr>
                        <td style="background:#202b3c;padding:30px;text-align:center;">

                            <h2 style="margin:0;color:#ffffff;font-size:23px;">
                                Thank You for Your Request!
                            </h2>

                            <p style="margin:10px 0 0;color:#dce3ec;font-size:13px;">
                                Your product request has been successfully received.
                            </p>

                        </td>
                    </tr>

                    <!-- INTRO -->
                    <tr>
                        <td style="padding:30px 30px 15px;">

                            <p style="margin:0 0 15px;font-size:14px;">
                                Dear <?php echo e($order->customer_name); ?>,
                            </p>

                            <p style="margin:0 0 12px;font-size:14px;line-height:23px;color:#555;">
                                Thank you for contacting us. We have successfully received
                                your product request.
                            </p>

                            <p style="margin:0;font-size:14px;line-height:23px;color:#555;">
                                Our team will review your requirements and contact you shortly
                                with the requested estimate.
                            </p>

                        </td>
                    </tr>

                    <!-- REQUEST INFORMATION -->
                    <tr>
                        <td style="padding:15px 30px;">

                            <h3 style="margin:0 0 15px;font-size:17px;color:#202b3c;">
                                Request Information
                            </h3>

                            <table width="100%" cellpadding="10" cellspacing="0"
                                style="border-collapse:collapse;border:1px solid #e5e7eb;">

                                <tr>
                                    <td width="35%" style="background:#f8fafc;border-bottom:1px solid #e5e7eb;">
                                        <strong>Request Number</strong>
                                    </td>

                                    <td style="border-bottom:1px solid #e5e7eb;">
                                        <?php echo e($order->order_number); ?>
                                    </td>
                                </tr>

                                <tr>
                                    <td style="background:#f8fafc;border-bottom:1px solid #e5e7eb;">
                                        <strong>Request Date</strong>
                                    </td>

                                    <td style="border-bottom:1px solid #e5e7eb;">
                                        <?php echo e($order->created_at->format('d M Y')); ?>
                                    </td>
                                </tr>

                                <tr>
                                    <td style="background:#f8fafc;">
                                        <strong>Status</strong>
                                    </td>

                                    <td>
                                        <?php echo e(ucfirst($order->status)); ?>
                                    </td>
                                </tr>

                            </table>

                        </td>
                    </tr>

                    <!-- PRODUCTS -->
                    <tr>
                        <td style="padding:15px 30px;">

                            <h3 style="margin:0 0 15px;font-size:17px;color:#202b3c;">
                                Your Requested Products
                            </h3>

                            <?php foreach ($order->details as $detail): ?>

                                <?php
                                    $product = $detail->product;



                                    $productImage = $product->featured_image_preview;



                                    // Decode attributes if required
                                    $attributes = $detail->attributes ?? [];

                                    if (is_string($attributes)) {
                                        $attributes = json_decode($attributes, true) ?: [];
                                    }
                                ?>

                                <table width="100%" cellpadding="0" cellspacing="0"
                                    style="border:1px solid #e5e7eb;margin-bottom:18px;border-collapse:collapse;">

                                    <!-- PRODUCT NAME -->
                                    <tr>
                                        <td colspan="2"
                                            style="background:#f8fafc;padding:12px 15px;border-bottom:1px solid #e5e7eb;">

                                            <strong style="font-size:15px;color:#202b3c;">
                                                <?php echo e($product->name ?? 'Product unavailable'); ?>
                                            </strong>

                                        </td>
                                    </tr>

                                    <!-- IMAGE AND DETAILS -->
                                    <tr>

                                        <td width="125" valign="top"
                                            style="padding:15px;">

                                            <?php if ($productImage): ?>

                                                <img
                                                    src="<?php echo e($productImage); ?>"
                                                    alt="<?php echo e($product->name ?? 'Product'); ?>"
                                                    width="100"
                                                    height="100"
                                                    style="display:block;width:100px;height:100px;object-fit:contain;border:1px solid #e5e7eb;background:#ffffff;"
                                                />

                                            <?php else: ?>

                                                <div style="width:100px;height:100px;background:#f3f4f6;text-align:center;line-height:100px;color:#999;font-size:12px;">
                                                    No Image
                                                </div>

                                            <?php endif; ?>

                                        </td>

                                        <td valign="top" style="padding:15px 15px 15px 0;">

                                            <p style="margin:0 0 12px;font-size:14px;color:#333;">
                                                <strong>Quantity:</strong>
                                                <?php echo e($detail->quantity); ?>
                                            </p>

                                            <p style="margin:0 0 8px;font-size:13px;font-weight:bold;color:#555;">
                                                Selected Attributes
                                            </p>

                                            <?php if (!empty($attributes)): ?>

                                                <table width="100%" cellpadding="7" cellspacing="0"
                                                    style="border-collapse:collapse;">

                                                    <?php foreach ($attributes as $attribute): ?>

                                                        <tr>

                                                            <td width="45%"
                                                                style="background:#f8fafc;border-bottom:1px solid #eeeeee;font-size:12px;color:#666;">
                                                                <?php echo e($attribute['attribute'] ?? ''); ?>
                                                            </td>

                                                            <td style="border-bottom:1px solid #eeeeee;font-size:12px;color:#333;">
                                                                <strong>
                                                                    <?php echo e($attribute['value'] ?? 'N/A'); ?>
                                                                </strong>
                                                            </td>

                                                        </tr>

                                                    <?php endforeach; ?>

                                                </table>

                                            <?php else: ?>

                                                <p style="margin:0;font-size:12px;color:#888;">
                                                    No attributes selected.
                                                </p>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                    <?php if (!empty($detail->notes)): ?>

                                        <tr>
                                            <td colspan="2"
                                                style="padding:12px 15px;background:#fafafa;border-top:1px solid #eeeeee;font-size:13px;">

                                                <strong>Product Notes:</strong>
                                                <?php echo e($detail->notes); ?>

                                            </td>
                                        </tr>

                                    <?php endif; ?>

                                </table>

                            <?php endforeach; ?>

                        </td>
                    </tr>

                    <!-- CLOSING MESSAGE -->
                    <tr>
                        <td style="padding:15px 30px 30px;">

                            <div style="padding:18px;background:#f8fafc;border-left:4px solid #1f7a4d;">

                                <p style="margin:0;font-size:14px;line-height:22px;color:#555;">
                                    Our team will get back to you regarding your request.
                                    If you have any additional questions, please feel free
                                    to contact us.
                                </p>

                            </div>

                            <p style="margin:25px 0 8px;font-size:14px;">
                                Thank you for your interest!
                            </p>

                            <p style="margin:0;font-size:13px;line-height:21px;color:#666;">
                                Regards,<br>
                                <strong>Customer Support Team</strong>
                            </p>

                        </td>
                    </tr>

                    <!-- FOOTER -->
                    <tr>
                        <td style="padding:18px 30px;background:#202b3c;text-align:center;">

                            <p style="margin:0;color:#ffffff;font-size:12px;">
                                Thank you for choosing us.
                            </p>

                            <p style="margin:8px 0 0;color:#cbd5e1;font-size:11px;">
                                This is an automatically generated email. Please do not reply directly.
                            </p>

                        </td>
                    </tr>

                </table>

            </td>
        </tr>

    </table>

</body>
</html>
