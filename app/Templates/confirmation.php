<?php
/**
 * Plantilla HTML de la Confirmacion de Servicios.
 * Variables disponibles: $reservation, $settings, $hotel, $airline,
 * $hotelName, $hotelStars, $hotelPhone, $hotelAddress,
 * $airlineName, $airlinePhone, $nights, $days.
 *
 * Escrita con tablas/CSS simple (sin flexbox/grid) para garantizar una
 * conversion fiel a PDF con Dompdf.
 */

$primary = $settings['primary_color'] ?? '#0b4f5c';
$primaryDark = '#073640';
$secondary = $settings['secondary_color'] ?? '#e7dcc8';
$accent = $settings['accent_color'] ?? '#c79a4b';
$agencyName = $settings['agency_name'] ?? 'Viajes Casal';
$logoPath = $settings['logo_path'] ?? '';
$footerNote = $settings['footer_note'] ?? '';
$whatsapp = $settings['whatsapp_phone'] ?? '';
$emergencyPhone = $settings['emergency_phone'] ?? '';
$website = $settings['website'] ?? '';
$termsUrl = $settings['terms_url'] ?? '';
$reviewUrl = $settings['review_url'] ?? '';
$instagram = $settings['instagram'] ?? '';
$facebook = $settings['facebook'] ?? '';
$tiktok = $settings['tiktok'] ?? '';

// Si las rutas de imagenes son relativas (/assets/uploads/...), y este HTML
// se va a pasar a Dompdf fuera del navegador, conviene resolverlas a rutas
// de archivo absolutas. PdfGenerator se encarga de eso antes de llamar aqui
// cuando sea necesario; en la vista previa del navegador funcionan tal cual.

$policiesDefault = "Cancelaciones: aplican cargos segun la politica del proveedor.\nModificaciones: sujetas a disponibilidad y cargos adicionales.\nNo Show: en caso de no presentarse, no habra reembolso.\nDocumentacion: es responsabilidad del pasajero contar con documentos vigentes.";
$policiesText = $settings['policies_text'] ?? $policiesDefault;

/**
 * Insignia circular con iniciales para la fila de "servicios incluidos".
 * Nota: se usan iniciales (no emoji) porque las fuentes usadas al generar
 * el PDF (DejaVu Sans) no incluyen glifos de emoji fuera del plano basico
 * de Unicode y los mostraban como texto crudo ("&#127976;"). Las iniciales
 * son ademas un estilo mas formal/consistente para un documento impreso.
 */
function conf_icon_circle(string $initials, string $label, string $bg, string $fg): string
{
    $initials = htmlspecialchars($initials, ENT_QUOTES, 'UTF-8');
    $label = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
    return "<td style=\"text-align:center;padding:0 10px;\">
        <div style=\"width:52px;height:52px;line-height:52px;border-radius:50%;background:{$bg};color:{$fg};font-size:15px;font-weight:700;letter-spacing:.02em;margin:0 auto 6px;\">{$initials}</div>
        <div style=\"font-size:10.5px;font-weight:700;color:#1c2b2e;\">{$label}</div>
    </td>";
}

function conf_lines(?string $text): array
{
    if (empty($text)) {
        return [];
    }
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text))));
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Confirmacion <?= e($reservation['folio'] ?? '') ?></title>
<style>
    @page { margin: 24px 26px; }
    * { box-sizing: border-box; }
    body {
        font-family: 'DejaVu Sans', 'Segoe UI', Arial, sans-serif;
        color: #1c2b2e;
        font-size: 12px;
        margin: 0;
        background: #fff;
    }
    table { border-collapse: collapse; width: 100%; }
    h1, h2, h3 { margin: 0; }
    .header {
        background: linear-gradient(135deg, <?= e($primaryDark) ?>, <?= e($primary) ?>);
        color: #ffffff;
        border-radius: 14px;
        padding: 22px 24px;
        margin-bottom: 16px;
    }
    .header .logo-cell { width: 60px; vertical-align: top; }
    .header .logo-box {
        width: 52px; height: 52px; border-radius: 10px; background: #fff;
        text-align: center; line-height: 52px; font-size: 22px; color: <?= e($primary) ?>;
        overflow: hidden;
    }
    .header .logo-box img { width: 100%; height: 100%; object-fit: contain; }
    .header .agency-name { font-size: 12px; letter-spacing: 2px; text-transform: uppercase; color: <?= e($secondary) ?>; padding-left: 10px; }
    .header .title { font-size: 27px; font-weight: 700; padding-left: 10px; padding-top: 4px; }
    .header .tagline { font-size: 11.5px; color: rgba(255,255,255,0.85); padding-left: 10px; padding-top: 4px; max-width: 380px; }
    .folio-box {
        background: rgba(255,255,255,0.12);
        border: 1px solid rgba(255,255,255,0.35);
        border-radius: 10px;
        padding: 10px 18px;
        text-align: center;
        float: right;
    }
    .folio-box .lbl { font-size: 9.5px; letter-spacing: 2px; color: <?= e($secondary) ?>; }
    .folio-box .val { font-size: 17px; font-weight: 700; color: #fff; margin-top: 2px; }

    .panel {
        border: 1px solid #e3e8e7;
        border-radius: 12px;
        padding: 16px 18px;
        margin-bottom: 14px;
    }
    .panel-title {
        font-size: 12.5px;
        font-weight: 700;
        color: <?= e($primaryDark) ?>;
        text-transform: uppercase;
        letter-spacing: .04em;
        margin-bottom: 10px;
        border-bottom: 2px solid <?= e($accent) ?>;
        padding-bottom: 6px;
    }
    .info-table td { padding: 5px 8px 5px 0; vertical-align: top; width: 25%; }
    .info-table .lbl { font-size: 9.5px; text-transform: uppercase; letter-spacing: .04em; color: #6b7b7e; }
    .info-table .val { font-size: 12.5px; font-weight: 700; color: #1c2b2e; margin-top: 1px; }

    .cols-3 td { width: 33.33%; vertical-align: top; padding: 0 6px; }
    .cols-2 td { width: 50%; vertical-align: top; padding: 0 6px; }
    .detail-card {
        border: 1px solid #e3e8e7;
        border-radius: 12px;
        padding: 12px 13px;
        min-height: 170px;
    }
    .detail-card h3 {
        font-size: 12px; color: <?= e($primaryDark) ?>; text-transform: uppercase; letter-spacing: .03em;
        border-bottom: 1px solid #e3e8e7; padding-bottom: 6px; margin-bottom: 8px;
    }
    .kv { width: 100%; margin-bottom: 2px; }
    .kv td { padding: 2px 0; font-size: 11px; vertical-align: top; }
    .kv td.k { color: #6b7b7e; width: 42%; }
    .kv td.v { font-weight: 700; color: #1c2b2e; width: 58%; }

    .badge-status {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        background: <?= e($secondary) ?>;
        color: <?= e($primaryDark) ?>;
    }

    ul.bullets { margin: 6px 0 0; padding-left: 16px; }
    ul.bullets li { font-size: 11px; margin-bottom: 3px; }

    .callout {
        background: #fdf1dc;
        border: 1px solid #f1d9ab;
        border-radius: 10px;
        padding: 12px 14px;
        font-size: 11px;
        margin-bottom: 14px;
    }
    .callout strong { color: #93630e; }

    .contacts-table td {
        border: 1px solid #e3e8e7;
        border-radius: 8px;
        padding: 8px 10px;
        font-size: 10.5px;
        width: 20%;
    }
    .contacts-table .lbl { color: #6b7b7e; font-size: 9px; text-transform: uppercase; }
    .contacts-table .val { font-weight: 700; margin-top: 2px; }

    .footer-band {
        background: <?= e($primary) ?>;
        color: #fff;
        border-radius: 12px;
        padding: 14px 18px;
        margin-top: 6px;
        font-size: 10.5px;
        text-align: center;
    }
    .footer-band .brand { font-weight: 700; font-size: 12.5px; margin-bottom: 3px; }
    .footer-band .muted { color: rgba(255,255,255,0.8); }

    table.services-row { margin: 4px 0 16px; }
    .stars { color: <?= e($accent) ?>; font-size: 12px; }
</style>
</head>
<body>

<div class="header">
    <table>
        <tr>
            <td class="logo-cell">
                <div class="logo-box">
                    <?php if ($logoPath): ?>
                        <img src="<?= e($logoPath) ?>" alt="logo">
                    <?php else: ?>
                        <?= e(mb_strtoupper(mb_substr($agencyName, 0, 1))) ?>
                    <?php endif; ?>
                </div>
            </td>
            <td>
                <div class="agency-name"><?= e($agencyName) ?></div>
                <div class="title">Confirmacion de Servicios</div>
                <div class="tagline">Tu viaje esta confirmado. Aqui encontraras toda la informacion importante.</div>
            </td>
            <td style="width:170px;">
                <div class="folio-box">
                    <div class="lbl">RESERVA</div>
                    <div class="val"><?= e($reservation['folio'] ?? '') ?></div>
                    <div style="margin-top:6px;"><span class="badge-status"><?= e(ucfirst($reservation['status'] ?? 'confirmada')) ?></span></div>
                </div>
            </td>
        </tr>
    </table>
</div>

<div class="panel">
    <div class="panel-title">Informacion de la reserva</div>
    <table class="info-table">
        <tr>
            <td>
                <div class="lbl">Titular de la reserva</div>
                <div class="val"><?= e($reservation['client_name'] ?? '') ?></div>
            </td>
            <td>
                <div class="lbl">Pasajeros</div>
                <div class="val"><?= (int) ($reservation['passengers_count'] ?? 1) ?> pasajero(s)</div>
            </td>
            <td>
                <div class="lbl">Destino</div>
                <div class="val"><?= e($reservation['destination'] ?? '') ?></div>
            </td>
            <td>
                <div class="lbl">Duracion</div>
                <div class="val"><?= $nights !== null ? ($days . ' dias / ' . $nights . ' noches') : '—' ?></div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="lbl">Fecha de salida</div>
                <div class="val"><?= format_date_es($reservation['start_date'] ?? null) ?></div>
            </td>
            <td>
                <div class="lbl">Fecha de retorno</div>
                <div class="val"><?= format_date_es($reservation['end_date'] ?? null) ?></div>
            </td>
            <td>
                <div class="lbl">Contacto WhatsApp 24/7</div>
                <div class="val"><?= e($whatsapp) ?></div>
            </td>
            <td>
                <div class="lbl">Agente que te atiende</div>
                <div class="val"><?= e($reservation['agent_name'] ?? $agencyName) ?></div>
            </td>
        </tr>
    </table>
</div>

<table class="services-row">
    <tr>
        <?php
        $services = [
            ['on' => !empty($reservation['svc_flight']), 'initials' => 'VU', 'label' => 'Vuelo'],
            ['on' => !empty($reservation['svc_hotel']), 'initials' => 'HT', 'label' => 'Hotel'],
            ['on' => !empty($reservation['svc_transfers']), 'initials' => 'TR', 'label' => 'Traslados'],
            ['on' => !empty($reservation['svc_activities']), 'initials' => 'AC', 'label' => 'Actividades'],
            ['on' => !empty($reservation['svc_insurance']), 'initials' => 'SG', 'label' => 'Seguro'],
            ['on' => !empty($reservation['svc_travel_partner']), 'initials' => 'TP', 'label' => 'Travel Partner'],
        ];
        foreach ($services as $svc):
            if (!$svc['on']) { continue; }
            echo conf_icon_circle($svc['initials'], $svc['label'], $secondary, $primaryDark);
        endforeach;
        ?>
    </tr>
</table>

<table class="cols-3">
    <tr>
        <?php if (!empty($reservation['svc_flight'])): ?>
        <td>
            <div class="detail-card">
                <h3>&#9992; Vuelo</h3>
                <table class="kv">
                    <tr><td class="k">Aerolinea</td><td class="v"><?= e($airlineName ?: '—') ?></td></tr>
                    <tr><td class="k">Reserva / booking</td><td class="v"><?= e($reservation['booking_reference'] ?: '—') ?></td></tr>
                    <tr><td class="k">Vuelo de ida</td><td class="v"><?= e($reservation['flight_out_number'] ?: '—') ?> <?= e($reservation['flight_out_route'] ?? '') ?></td></tr>
                    <tr><td class="k">Salida ida</td><td class="v"><?= format_date_es($reservation['flight_out_date'] ?? null) ?> <?= e($reservation['flight_out_departure'] ?? '') ?></td></tr>
                    <tr><td class="k">Llegada ida</td><td class="v"><?= e($reservation['flight_out_arrival'] ?: '—') ?></td></tr>
                    <tr><td class="k">Vuelo de regreso</td><td class="v"><?= e($reservation['flight_ret_number'] ?: '—') ?> <?= e($reservation['flight_ret_route'] ?? '') ?></td></tr>
                    <tr><td class="k">Salida regreso</td><td class="v"><?= format_date_es($reservation['flight_ret_date'] ?? null) ?> <?= e($reservation['flight_ret_departure'] ?? '') ?></td></tr>
                    <tr><td class="k">Llegada regreso</td><td class="v"><?= e($reservation['flight_ret_arrival'] ?: '—') ?></td></tr>
                </table>
                <?php $baggage = conf_lines($reservation['baggage_info'] ?? null); if ($baggage): ?>
                    <div style="font-size:9.5px;text-transform:uppercase;color:#6b7b7e;margin-top:8px;">Equipaje permitido</div>
                    <ul class="bullets"><?php foreach ($baggage as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul>
                <?php endif; ?>
            </div>
        </td>
        <?php endif; ?>

        <?php if (!empty($reservation['svc_hotel'])): ?>
        <td>
            <div class="detail-card">
                <h3>Hotel</h3>
                <table class="kv">
                    <tr><td class="k">Nombre</td><td class="v"><?= e($hotelName ?: '—') ?></td></tr>
                    <tr><td class="k">Categoria</td><td class="v"><span class="stars"><?= str_repeat('&#9733;', max(0, min(5, (int) $hotelStars))) ?></span></td></tr>
                    <tr><td class="k">Habitacion</td><td class="v"><?= e($reservation['room_type'] ?: '—') ?></td></tr>
                    <tr><td class="k">Check-in</td><td class="v"><?= format_date_es($reservation['check_in_date'] ?? null) ?> <?= e($reservation['check_in_time'] ?? '') ?></td></tr>
                    <tr><td class="k">Check-out</td><td class="v"><?= format_date_es($reservation['check_out_date'] ?? null) ?> <?= e($reservation['check_out_time'] ?? '') ?></td></tr>
                    <tr><td class="k">Plan alimenticio</td><td class="v"><?= e($reservation['meal_plan'] ?: '—') ?></td></tr>
                </table>
                <?php $highlights = conf_lines($reservation['hotel_highlights'] ?? null); if ($highlights): ?>
                    <div style="font-size:9.5px;text-transform:uppercase;color:#6b7b7e;margin-top:8px;">Datos destacables</div>
                    <ul class="bullets"><?php foreach ($highlights as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul>
                <?php endif; ?>
            </div>
        </td>
        <?php endif; ?>

        <?php if (!empty($reservation['svc_transfers'])): ?>
        <td>
            <div class="detail-card">
                <h3>Traslados</h3>
                <div style="font-size:9.5px;text-transform:uppercase;color:#6b7b7e;">Ida</div>
                <table class="kv">
                    <tr><td class="k">Origen</td><td class="v"><?= e($reservation['transfer_in_origin'] ?: '—') ?></td></tr>
                    <tr><td class="k">Destino</td><td class="v"><?= e($reservation['transfer_in_destination'] ?: '—') ?></td></tr>
                    <tr><td class="k">Fecha</td><td class="v"><?= format_date_es($reservation['transfer_in_date'] ?? null) ?></td></tr>
                    <tr><td class="k">Horario</td><td class="v"><?= e($reservation['transfer_in_time'] ?: '—') ?></td></tr>
                    <tr><td class="k">Operador</td><td class="v"><?= e($reservation['transfer_in_operator'] ?: '—') ?></td></tr>
                </table>
                <div style="font-size:9.5px;text-transform:uppercase;color:#6b7b7e;margin-top:8px;">Regreso</div>
                <table class="kv">
                    <tr><td class="k">Origen</td><td class="v"><?= e($reservation['transfer_out_origin'] ?: '—') ?></td></tr>
                    <tr><td class="k">Destino</td><td class="v"><?= e($reservation['transfer_out_destination'] ?: '—') ?></td></tr>
                    <tr><td class="k">Fecha</td><td class="v"><?= format_date_es($reservation['transfer_out_date'] ?? null) ?></td></tr>
                    <tr><td class="k">Horario</td><td class="v"><?= e($reservation['transfer_out_time'] ?: '—') ?></td></tr>
                    <tr><td class="k">Operador</td><td class="v"><?= e($reservation['transfer_out_operator'] ?: '—') ?></td></tr>
                </table>
            </div>
        </td>
        <?php endif; ?>
    </tr>
</table>

<?php if (!empty($reservation['svc_activities']) && !empty($reservation['activities'])): ?>
<div class="panel">
    <div class="panel-title">Actividades y tours incluidos</div>
    <table>
        <tr>
            <th style="text-align:left;font-size:10px;color:#6b7b7e;padding:4px 6px;border-bottom:1px solid #e3e8e7;">Actividad</th>
            <th style="text-align:left;font-size:10px;color:#6b7b7e;padding:4px 6px;border-bottom:1px solid #e3e8e7;">Fecha</th>
            <th style="text-align:left;font-size:10px;color:#6b7b7e;padding:4px 6px;border-bottom:1px solid #e3e8e7;">Hora</th>
            <th style="text-align:left;font-size:10px;color:#6b7b7e;padding:4px 6px;border-bottom:1px solid #e3e8e7;">Notas</th>
        </tr>
        <?php foreach ($reservation['activities'] as $act): ?>
        <tr>
            <td style="padding:5px 6px;font-size:11px;font-weight:700;"><?= e($act['name']) ?></td>
            <td style="padding:5px 6px;font-size:11px;"><?= format_date_es($act['activity_date'] ?? null) ?></td>
            <td style="padding:5px 6px;font-size:11px;"><?= e($act['activity_time'] ?: '—') ?></td>
            <td style="padding:5px 6px;font-size:11px;"><?= e($act['notes'] ?: '—') ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php endif; ?>

<?php if (!empty($reservation['svc_insurance'])): ?>
<div class="panel">
    <div class="panel-title">Seguro de viaje</div>
    <table class="info-table">
        <tr>
            <td><div class="lbl">Aseguradora</div><div class="val"><?= e($reservation['insurance_provider'] ?: '—') ?></div></td>
            <td><div class="lbl">Telefono de asistencia</div><div class="val"><?= e($reservation['insurance_phone'] ?: '—') ?></div></td>
            <td><div class="lbl">No. de poliza</div><div class="val"><?= e($reservation['insurance_policy'] ?: '—') ?></div></td>
            <td></td>
        </tr>
    </table>
</div>
<?php endif; ?>

<?php if (!empty($reservation['important_notes'])): ?>
<div class="callout">
    <strong>&#9888; Consideraciones importantes</strong><br>
    <?= nl2br(e($reservation['important_notes'])) ?>
</div>
<?php endif; ?>

<table class="cols-2" style="margin-bottom:14px;">
    <tr>
        <td>
            <div class="detail-card" style="min-height:auto;">
                <h3>Politicas principales</h3>
                <ul class="bullets">
                    <?php foreach (conf_lines($policiesText) as $line): ?>
                        <li><?= e($line) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </td>
        <td>
            <div class="detail-card" style="min-height:auto;">
                <h3>Documentos recomendados</h3>
                <ul class="bullets">
                    <li>Pasaporte / identificacion oficial vigente</li>
                    <li>Pase de abordar</li>
                    <li>Confirmacion de hotel (este documento)</li>
                    <li>Tarjeta bancaria</li>
                    <li>Comprobante de seguro de viaje</li>
                </ul>
                <?php if ($termsUrl): ?>
                    <div style="margin-top:8px;font-size:10.5px;"><a href="<?= e($termsUrl) ?>" style="color:<?= e($primary) ?>;font-weight:700;">Consulta aqui los terminos completos &rarr;</a></div>
                <?php endif; ?>
            </div>
        </td>
    </tr>
</table>

<table class="contacts-table">
    <tr>
        <td>
            <div class="lbl">Travel Partner</div>
            <div class="val">WhatsApp 24/7</div>
            <div><?= e($whatsapp ?: '—') ?></div>
        </td>
        <td>
            <div class="lbl">Emergencias</div>
            <div class="val">&nbsp;</div>
            <div><?= e($emergencyPhone ?: '—') ?></div>
        </td>
        <td>
            <div class="lbl">Aerolinea</div>
            <div class="val"><?= e($airlineName ?: '—') ?></div>
            <div><?= e($airlinePhone ?: '—') ?></div>
        </td>
        <td>
            <div class="lbl">Seguro de viaje</div>
            <div class="val"><?= e($reservation['insurance_provider'] ?: '—') ?></div>
            <div><?= e($reservation['insurance_phone'] ?: '—') ?></div>
        </td>
        <td>
            <div class="lbl">Hotel</div>
            <div class="val"><?= e($hotelName ?: '—') ?></div>
            <div><?= e($hotelPhone ?: '—') ?></div>
        </td>
    </tr>
</table>

<div class="footer-band">
    <div class="brand">&iexcl;Gracias por viajar con nosotros!</div>
    <div class="muted"><?= e($footerNote) ?></div>
    <div class="muted" style="margin-top:6px;">
        <?= e($website) ?><?php if ($instagram): ?> &nbsp;&bull;&nbsp; IG <?= e($instagram) ?><?php endif; ?><?php if ($facebook): ?> &nbsp;&bull;&nbsp; FB <?= e($facebook) ?><?php endif; ?><?php if ($tiktok): ?> &nbsp;&bull;&nbsp; TikTok <?= e($tiktok) ?><?php endif; ?>
    </div>
</div>

</body>
</html>
