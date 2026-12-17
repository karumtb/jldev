<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Product Request Confirmation</title>
</head>
<body style="margin:0;padding:20px;background:#f4f4f4;font-family:Arial,sans-serif;">

    <div style="max-width:700px;margin:auto;background:#fff;padding:25px;">

        <h2 style="color:#333;">Thank You for Your Product Request!</h2>

        <p>
            Dear <?php echo e($order->customer_name); ?>,
        </p>

        <p>
            Thank you for contacting us. We have successfully received
            your product request.
        </p>

        <p>
            Our team will review your requirements and contact you shortly.
        </p>

        <h3>Your Request Information</h3>

        <table width="100%" cellpadding="8" cellspacing="0" border="1"
            style="border-collapse:collapse;border-color:#ddd;">

            <tr>
                <td><strong>Request Number</strong></td>
                <td><?php echo e($order->order_number); ?></td>
            </tr>

            <tr>
                <td><strong>Request Date</strong></td>
                <td><?php echo e($order->created_at->format('d M Y')); ?></td>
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

            </div>

        <?php endforeach; ?>

        <p>
            Our team will get back to you regarding your request.
        </p>

        <p>
            Thank you for your interest!
        </p>

        <p>
            Regards,<br>
            Customer Support Team
        </p>

    </div>

</body>
</html>
