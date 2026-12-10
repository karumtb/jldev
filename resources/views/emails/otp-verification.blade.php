
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JLDEV OTP Verification</title>
</head>

<body style="margin:0;padding:0;background:#f4f4f4;font-family:Arial,Helvetica,sans-serif;">

<table width="100%" cellpadding="0" cellspacing="0" border="0"
       style="background:#f4f4f4;padding:30px 10px;">

    <tr>
        <td align="center">

            <table width="600" cellpadding="0" cellspacing="0" border="0"
                   style="width:100%;max-width:600px;background:#ffffff;border:1px solid #eeeeee;">

                <!-- Header -->
                <tr>
                    <td align="center"
                        style="background:#D9A36A;padding:25px;">

                        <h1 style="margin:0;color:#ffffff;font-size:28px;letter-spacing:2px;">
                            JLDEV
                        </h1>

                        <p style="margin:8px 0 0;color:#ffffff;font-size:13px;">
                            Your Trusted Business Partner
                        </p>

                    </td>
                </tr>

                <!-- Email Content -->
                <tr>
                    <td style="padding:35px 30px;">

                        <h2 style="margin:0 0 20px;color:#222222;font-size:23px;">
                            Email Verification
                        </h2>

                        <p style="font-size:15px;color:#555555;line-height:25px;">
                            Hello <strong>{{ $user->name }}</strong>,
                        </p>

                        <p style="font-size:15px;color:#555555;line-height:25px;">
                            Thank you for registering with JLDEV.
                            Please use the verification code below to
                            complete your account registration.
                        </p>

                        <!-- OTP -->
                        <table width="100%" cellpadding="0" cellspacing="0">
                            <tr>
                                <td align="center"
                                    style="background:#FBF6F0;
                                           border:1px dashed #D9A36A;
                                           padding:25px 10px;">

                                    <p style="margin:0 0 12px;color:#777777;
                                              font-size:13px;letter-spacing:1px;">
                                        YOUR VERIFICATION CODE
                                    </p>

                                    <h1 style="margin:0;color:#B7793F;
                                               font-size:36px;letter-spacing:10px;">
                                        {{ $otp }}
                                    </h1>

                                </td>
                            </tr>
                        </table>

                        <p style="margin-top:25px;font-size:14px;
                                  color:#555555;line-height:24px;">
                            This verification code will expire in
                            <strong>5 minutes</strong>.
                        </p>

                        <p style="font-size:14px;color:#555555;line-height:24px;">
                            For your security, never share this OTP with anyone.
                        </p>

                        <p style="margin-top:30px;font-size:14px;color:#555555;">
                            Best Regards,<br>
                            <strong style="color:#B7793F;">JLDEV Team</strong>
                        </p>

                    </td>
                </tr>

                <!-- Footer -->
                <tr>
                    <td align="center"
                        style="background:#f8f8f8;padding:20px;
                               border-top:1px solid #eeeeee;">

                        <p style="margin:0;color:#777777;font-size:12px;">
                            © {{ date('Y') }} JLDEV. All Rights Reserved.
                        </p>

                        <p style="margin:8px 0 0;color:#999999;font-size:12px;">
                            This is an automated email. Please do not reply.
                        </p>

                    </td>
                </tr>

            </table>

        </td>
    </tr>

</table>

</body>
</html>
