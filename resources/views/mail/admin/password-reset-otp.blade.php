<x-mail::message>
# Admin password reset code

Use the verification code below to continue resetting your Mahalakshmi administrator password.

<div style="margin: 24px 0; text-align: center; font-size: 32px; font-weight: 700; letter-spacing: 8px; color: #811329;">
{{ $otp }}
</div>

This code expires in {{ $expiresInMinutes }} minutes and can be used only once. If you did not request this change, you can safely ignore this email.

Thanks,<br>
Mahalakshmi Administration
</x-mail::message>
