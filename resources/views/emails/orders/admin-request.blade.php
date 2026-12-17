
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Product Request</title>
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
                        <td style="background:#202b3c;padding:25px 30px;">

                            <h2 style="margin:0;color:#ffffff;font-size:23px;font-weight:700;">
                                New Product Request
                            </h2>

                            <p style="margin:8px 0 0;color:#dce3ec;font-size:13px;">
                                A new estimate request has been submitted.
                            </p>

                        </td>
                    </tr>

                    <!-- INTRO -->
                    <tr>
                        <td style="padding:25px 30px 10px;">

                            <p style="margin:0 0 12px;font-size:14px;">
                                Hello Admin,
                            </p>

                            <p style="margin:0;color:#666;font-size:14px;line-height:22px;">
                                A new product request has been received through your website.
                                Please review the customer details and requested products below.
                            </p>

                        </td>
                    </tr>

                    <!-- CUSTOMER INFORMATION -->
                    <tr>
                        <td style="padding:15px 30px;">

                            <h3 style="margin:0 0 15px;font-size:17px;color:#202b3c;">
                                Customer Information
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
                                        <strong>Customer Name</strong>
                                    </td>
                                    <td style="border-bottom:1px solid #e5e7eb;">
                                        <?php echo e($order->customer_name); ?>
                                    </td>
                                </tr>

                                <tr>
                                    <td style="background:#f8fafc;border-bottom:1px solid #e5e7eb;">
                                        <strong>Email</strong>
                                    </td>
                                    <td style="border-bottom:1px solid #e5e7eb;">
                                        <?php echo e($order->email); ?>
                                    </td>
                                </tr>

                                <tr>
                                    <td style="background:#f8fafc;border-bottom:1px solid #e5e7eb;">
                                        <strong>Phone</strong>
                                    </td>
                                    <td style="border-bottom:1px solid #e5e7eb;">
                                        <?php echo e($order->phone ?? 'N/A'); ?>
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

                    <!-- REQUESTED PRODUCTS -->
                    <tr>
                        <td style="padding:15px 30px;">

                            <h3 style="margin:0 0 15px;font-size:17px;color:#202b3c;">
                                Requested Products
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

                                    <!-- PRODUCT HEADER -->
                                    <tr>
                                        <td colspan="2"
                                            style="background:#f8fafc;padding:12px 15px;border-bottom:1px solid #e5e7eb;">

                                            <strong style="font-size:15px;color:#202b3c;">
                                                <?php echo e($product->name ?? 'Product unavailable'); ?>
                                            </strong>

                                        </td>
                                    </tr>

                                    <!-- PRODUCT IMAGE AND DETAILS -->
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

                    <!-- CUSTOMER MESSAGE -->
                    <tr>
                        <td style="padding:15px 30px 25px;">

                            <h3 style="margin:0 0 12px;font-size:17px;color:#202b3c;">
                                Customer Message
                            </h3>

                            <div style="padding:15px;background:#f8fafc;border:1px solid #e5e7eb;font-size:13px;line-height:22px;color:#555;">

                                <?php echo nl2br(e($order->message ?? 'No additional message.')); ?>

                            </div>

                        </td>
                    </tr>

                    <!-- FOOTER -->
                    <tr>
                        <td style="padding:20px 30px;background:#202b3c;">

                            <p style="margin:0;color:#ffffff;font-size:13px;line-height:21px;">
                                Please log in to the admin panel to review this product request.
                            </p>

                            <p style="margin:12px 0 0;color:#cbd5e1;font-size:12px;">
                                Regards,<br>
                                Website Notification System
                            </p>

                        </td>
                    </tr>

                </table>

            </td>
        </tr>

    </table>

</body>
</html>
