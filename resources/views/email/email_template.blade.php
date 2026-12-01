<!DOCTYPE html>
<html lang="es-CL">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Solicitud de cuenta | Hospital San Juan de Dios</title>
</head>
<body style="margin:0;padding:0;background:#edf2f5;font-family:Arial,Helvetica,sans-serif;color:#243c4b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#edf2f5;">
<tr><td align="center" style="padding:24px 12px;">
<table role="presentation" width="680" cellpadding="0" cellspacing="0" style="width:100%;max-width:680px;background:#fff;border:1px solid #dce5eb;">
<tr><td style="padding:24px;border-top:5px solid #11758a;border-bottom:1px solid #e1e9ee;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
<td width="70"><img src="{{ isset($message) ? $message->embed(public_path('assets/images/small/logo.jpg')) : asset('assets/images/small/logo.jpg') }}" width="54" height="54" alt="Hospital San Juan de Dios" style="display:block;border:0;"></td>
<td><p style="margin:0 0 5px;font-size:18px;font-weight:bold;color:#16566c;">Hospital San Juan de Dios</p><p style="margin:0;font-size:12px;color:#596e7b;">Unidad de Transformación Digital</p><p style="margin:4px 0 0;font-size:12px;color:#596e7b;">Gestión de cuentas y accesos institucionales</p></td>
</tr></table>
</td></tr>
<tr><td style="padding:24px 24px 12px;">
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3;color:#203746;">Solicitud de cuenta y accesos</h1>
@if ($requiereVisacion ?? true)
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fff8e8;border-left:4px solid #b47a12;"><tr><td style="padding:16px;">
<p style="margin:0 0 8px;font-size:14px;font-weight:bold;color:#78500a;">Pendiente de visación de la jefatura de unidad</p>
<p style="margin:0;font-size:13px;line-height:1.6;color:#644d25;">Esta solicitud requiere la revisión y autorización del jefe o jefa de la unidad antes de gestionar la creación de la cuenta y los accesos.</p>
</td></tr></table>
<p style="margin:18px 0 8px;font-size:14px;line-height:1.6;">Estimado/a {{ $nombreJefatura ?? 'jefe o jefa de unidad' }}:</p>
@if (!empty($nombreJefatura))
<p style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#596e7b;"><strong>Jefatura destinataria:</strong> {{ $nombreJefatura }}</p>
@endif
@if (!empty($nombreSubrogante))
<p style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#596e7b;"><strong>Jefatura subrogante en copia:</strong> {{ $nombreSubrogante }}</p>
@endif
<p style="margin:0 0 12px;font-size:13px;line-height:1.7;">Revise los datos y sistemas solicitados que se detallan a continuación. Para otorgar su visación, responda este correo indicando expresamente su autorización o las observaciones correspondientes.</p>
<p style="margin:0 0 8px;font-size:13px;line-height:1.7;">Dirija su respuesta a <a href="mailto:{{ config('app.EMAIL_CREAR_CUENTA') }}" style="color:#16566c;">{{ config('app.EMAIL_CREAR_CUENTA') }}</a>, conservando el detalle de esta solicitud.</p>
@else
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#edf7f2;border-left:4px solid #2d7b59;"><tr><td style="padding:16px;">
<p style="margin:0 0 8px;font-size:14px;font-weight:bold;color:#235b43;">Solicitud autorizada por jefatura</p>
<p style="margin:0;font-size:13px;line-height:1.6;color:#315f4b;">Autorizada por {{ $autorizadoPor ?? 'la jefatura solicitante' }}. Se remite a gestión de cuentas para su revisión y tramitación.</p>
</td></tr></table>
<p style="margin:18px 0 8px;font-size:13px;line-height:1.7;">Se solicita gestionar las cuentas y accesos detallados a continuación. Esta notificación no confirma la creación ni la habilitación de los accesos.</p>
@endif
</td></tr>
<tr><td style="padding:8px 24px 24px;">
@foreach ($data as $value)
<table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #dce5eb;border-collapse:collapse;margin:12px 0 20px;font-size:13px;line-height:1.6;">
<tr><th colspan="2" align="left" style="padding:12px 14px;background:#16566c;color:#fff;font-size:15px;">{{ $value['nombre_completo'] }}</th></tr>
@foreach (['RUN' => $value['run'] ?? '', 'Correo electrónico' => $value['email'] ?? '', 'Teléfono' => $value['telefono'] ?? '', 'Estamento' => $value['estamento'] ?? '', 'Unidad / servicio' => $value['nombre_unidad'] ?? ''] as $label => $detail)
<tr><th scope="row" width="35%" align="left" valign="top" style="padding:9px 14px;background:#f5f8fa;border-bottom:1px solid #e1e9ee;color:#4e6573;font-weight:normal;">{{ $label }}</th><td style="padding:9px 14px;border-bottom:1px solid #e1e9ee;overflow-wrap:anywhere;">{{ $detail ?: 'No informado' }}</td></tr>
@endforeach
@if (in_array(mb_strtoupper(trim($value['estamento'] ?? '')), ['BECADO', 'INTERNO']))
@foreach (['RUN tutor' => $value['RUN_tutor'] ?? '', 'Inicio de rotación' => $value['inicio_rotacion'] ?? '', 'Término de rotación' => $value['fin_rotacion'] ?? ''] as $label => $detail)
<tr><th scope="row" align="left" style="padding:9px 14px;background:#f5f8fa;border-bottom:1px solid #e1e9ee;font-weight:normal;">{{ $label }}</th><td style="padding:9px 14px;border-bottom:1px solid #e1e9ee;">{{ $detail ?: 'No informado' }}</td></tr>
@endforeach
@endif
<tr><th scope="row" align="left" valign="top" style="padding:12px 14px;background:#f5f8fa;font-weight:normal;">Sistemas solicitados</th><td style="padding:12px 14px;">
@forelse (array_filter(array_map('trim', explode(',', $value['sistemas'] ?? ''))) as $sistema)
<p style="margin:0 0 4px;">{{ $sistema }}</p>
@empty
<span style="color:#596e7b;">Sin sistemas de cuenta general informados.</span>
@endforelse
</td></tr>
</table>
@endforeach
<p style="margin:0;font-size:12px;line-height:1.7;color:#596e7b;">Los accesos son personales e intransferibles y deben corresponder a las funciones del funcionario. No envíe contraseñas por correo electrónico.</p>
</td></tr>
<tr><td style="padding:18px 24px;background:#f5f8fa;border-top:1px solid #dce5eb;">
<p style="margin:0 0 5px;font-size:12px;font-weight:bold;color:#16566c;">Hospital San Juan de Dios · Transformación Digital</p>
<p style="margin:0;font-size:11px;line-height:1.6;color:#596e7b;">Notificación institucional generada por el Portal de Aplicativos. Este correo contiene información de uso interno.</p>
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
