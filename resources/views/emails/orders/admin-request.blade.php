<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>New Product Request</title>
</head>
<body style="margin:0;padding:20px;background:#f4f4f4;font-family:Arial,sans-serif;">

    <div style="max-width:700px;margin:auto;background:#fff;padding:25px;">

        <h2 style="color:#333;">New Product Request Received</h2>

        <p>Hello Admin,</p>

        <p>A new product request has been submitted through your website.</p>

        <h3>Customer Information</h3>

        <table width="100%" cellpadding="8" cellspacing="0" border="1"
            style="border-collapse:collapse;border-color:#ddd;">

            <tr>
                <td><strong>Request Number</strong></td>
                <td><?php echo e($order->order_number); ?></td>
            </tr>

            <tr>
                <td><strong>Customer Name</strong></td>
                <td><?php echo e($order->customer_name); ?></td>
            </tr>

            <tr>
                <td><strong>Email</strong></td>
                <td><?php echo e($order->email); ?></td>
            </tr>

            <tr>
                <td><strong>Phone</strong></td>
                <td><?php echo e($order->phone ?? 'N/A'); ?></td>
            </tr>

            <tr>
                <td><strong>Status</strong></td>
                <td><?php echo e(ucfirst($order->status)); ?></td>
            </tr>

        </table>

        <h3>Requested Products</h3>

        <?php foreach ($order->details as $detail): ?>

            <div style="border:1px solid #ddd;padding:15px;margin-bottom:15px;">

                <h4>
                    <?php echo e($detail->product->name ?? 'Product unavailable'); ?>
                </h4>

                <p>
                    <strong>Variant:</strong>
                    <?php echo e($detail->variant_name ?? 'N/A'); ?>
                </p>

                <p>
                    <strong>Quantity:</strong>
                    <?php echo e($detail->quantity); ?>
                </p>

                <strong>Selected Attributes:</strong>

                <ul>
                    <?php foreach ($detail->selectedAttributes as $attribute): ?>
                        <li><?php echo e($attribute->name); ?></li>
                    <?php endforeach; ?>
                </ul>

                <p>
                    <strong>Notes:</strong>
                    <?php echo e($detail->notes ?? 'N/A'); ?>
                </p>

            </div>

        <?php endforeach; ?>

        <h3>Customer Message</h3>

        <p><?php echo nl2br(e($order->message ?? 'No additional message.')); ?></p>

        <p>Please log in to the admin panel to review this request.</p>

        <p>Regards,<br>Website Notification System</p>

    </div>

</body>
</html>
