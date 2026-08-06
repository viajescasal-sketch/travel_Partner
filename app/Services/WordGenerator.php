<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Airline;
use App\Models\Hotel;
use App\Models\Settings;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\Style\Language;

/**
 * Genera la confirmacion de servicios como documento Word (.docx),
 * construido de forma nativa con PhpWord (tablas y estilos), para que
 * el archivo se vea limpio y totalmente editable en Word.
 */
final class WordGenerator
{
    public static function stream(array $reservation): void
    {
        $settings = Settings::all();

        $hotel = !empty($reservation['hotel_id']) ? Hotel::find((int) $reservation['hotel_id']) : null;
        $airline = !empty($reservation['airline_id']) ? Airline::find((int) $reservation['airline_id']) : null;

        $hotelName = $reservation['hotel_name_override'] ?: ($hotel['name'] ?? '—');
        $hotelStars = (int) ($reservation['hotel_stars_override'] ?: ($hotel['stars'] ?? 5));
        $hotelPhone = $hotel['phone'] ?? '—';
        $airlineName = $reservation['airline_name'] ?: ($airline['name'] ?? '—');
        $airlinePhone = $airline['phone'] ?? '—';

        $nights = nights_between($reservation['check_in_date'] ?? null, $reservation['check_out_date'] ?? null)
            ?? nights_between($reservation['start_date'] ?? null, $reservation['end_date'] ?? null);
        $days = $nights !== null ? $nights + 1 : null;

        $primary = $settings['primary_color'] ?? '0b4f5c';
        $primaryHex = ltrim($primary, '#');
        $accentHex = ltrim($settings['accent_color'] ?? 'c79a4b', '#');
        $secondaryHex = ltrim($settings['secondary_color'] ?? 'e7dcc8', '#');

        $phpWord = new PhpWord();
        $phpWord->getSettings()->setThemeFontLang(new Language(Language::ES_ES));
        $phpWord->setDefaultFontName('Calibri');
        $phpWord->setDefaultFontSize(10);

        $section = $phpWord->addSection(['marginTop' => 700, 'marginBottom' => 700, 'marginLeft' => 900, 'marginRight' => 900]);

        // ---- Encabezado ---------------------------------------------------
        $headerTable = $section->addTable(['borderSize' => 0, 'cellMargin' => 80, 'width' => 100 * 50, 'unit' => 'pct']);
        $headerTable->addRow();
        $cellTitle = $headerTable->addCell(7000, ['valign' => 'center']);
        $cellTitle->addText(strtoupper($settings['agency_name'] ?? 'Viajes Casal'), ['size' => 9, 'color' => $accentHex, 'bold' => true]);
        $cellTitle->addText('Confirmacion de Servicios', ['size' => 20, 'bold' => true, 'color' => $primaryHex]);
        $cellTitle->addText('Tu viaje esta confirmado. Aqui encontraras toda la informacion importante.', ['size' => 9, 'color' => '555555']);

        $cellFolio = $headerTable->addCell(3000, ['valign' => 'center', 'bgColor' => $secondaryHex]);
        $cellFolio->addText('RESERVA', ['size' => 8, 'bold' => true, 'color' => $primaryHex], ['alignment' => Jc::CENTER]);
        $cellFolio->addText((string) ($reservation['folio'] ?? ''), ['size' => 13, 'bold' => true, 'color' => $primaryHex], ['alignment' => Jc::CENTER]);
        $cellFolio->addText(strtoupper((string) ($reservation['status'] ?? 'confirmada')), ['size' => 8, 'bold' => true, 'color' => '555555'], ['alignment' => Jc::CENTER]);

        $section->addTextBreak(1);

        // ---- Informacion de la reserva -------------------------------------
        self::heading($section, 'Informacion de la reserva', $primaryHex, $accentHex);
        $info = [
            ['Titular de la reserva', $reservation['client_name'] ?? ''],
            ['Pasajeros', (string) (int) ($reservation['passengers_count'] ?? 1)],
            ['Destino', $reservation['destination'] ?? ''],
            ['Duracion', $nights !== null ? "{$days} dias / {$nights} noches" : '—'],
            ['Fecha de salida', format_date_es($reservation['start_date'] ?? null)],
            ['Fecha de retorno', format_date_es($reservation['end_date'] ?? null)],
            ['Contacto WhatsApp 24/7', $settings['whatsapp_phone'] ?? ''],
            ['Agente', $reservation['agent_name'] ?? ($settings['agency_name'] ?? '')],
        ];
        self::kvTable($section, $info, $primaryHex);
        $section->addTextBreak(1);

        // ---- Servicios incluidos -------------------------------------------
        $services = [];
        if (!empty($reservation['svc_flight'])) { $services[] = 'Vuelo'; }
        if (!empty($reservation['svc_hotel'])) { $services[] = 'Hotel'; }
        if (!empty($reservation['svc_transfers'])) { $services[] = 'Traslados'; }
        if (!empty($reservation['svc_activities'])) { $services[] = 'Actividades y tours'; }
        if (!empty($reservation['svc_insurance'])) { $services[] = 'Seguro de viaje'; }
        if (!empty($reservation['svc_travel_partner'])) { $services[] = 'Travel Partner 24/7'; }
        if ($services) {
            self::heading($section, 'Servicios incluidos', $primaryHex, $accentHex);
            $section->addText(implode('   •   ', $services), ['bold' => true, 'color' => $primaryHex, 'size' => 10]);
            $section->addTextBreak(1);
        }

        // ---- Vuelo -----------------------------------------------------------
        if (!empty($reservation['svc_flight'])) {
            self::heading($section, 'Vuelo', $primaryHex, $accentHex);
            self::kvTable($section, [
                ['Aerolinea', $airlineName],
                ['No. de reserva / booking', $reservation['booking_reference'] ?? '—'],
                ['Vuelo de ida', trim(($reservation['flight_out_number'] ?? '') . '  ' . ($reservation['flight_out_route'] ?? ''))],
                ['Salida ida', trim(format_date_es($reservation['flight_out_date'] ?? null) . '  ' . ($reservation['flight_out_departure'] ?? ''))],
                ['Llegada ida', $reservation['flight_out_arrival'] ?? '—'],
                ['Vuelo de regreso', trim(($reservation['flight_ret_number'] ?? '') . '  ' . ($reservation['flight_ret_route'] ?? ''))],
                ['Salida regreso', trim(format_date_es($reservation['flight_ret_date'] ?? null) . '  ' . ($reservation['flight_ret_departure'] ?? ''))],
                ['Llegada regreso', $reservation['flight_ret_arrival'] ?? '—'],
            ], $primaryHex);
            $baggage = self::lines($reservation['baggage_info'] ?? null);
            if ($baggage) {
                $section->addText('Equipaje permitido:', ['bold' => true, 'size' => 9]);
                foreach ($baggage as $line) {
                    $section->addListItem($line, 0, ['size' => 9]);
                }
            }
            $section->addTextBreak(1);
        }

        // ---- Hotel -------------------------------------------------------------
        if (!empty($reservation['svc_hotel'])) {
            self::heading($section, 'Hotel', $primaryHex, $accentHex);
            self::kvTable($section, [
                ['Nombre', $hotelName],
                ['Categoria', str_repeat('★', max(0, min(5, $hotelStars)))],
                ['Habitacion', $reservation['room_type'] ?? '—'],
                ['Check-in', trim(format_date_es($reservation['check_in_date'] ?? null) . '  ' . ($reservation['check_in_time'] ?? ''))],
                ['Check-out', trim(format_date_es($reservation['check_out_date'] ?? null) . '  ' . ($reservation['check_out_time'] ?? ''))],
                ['Plan alimenticio', $reservation['meal_plan'] ?? '—'],
            ], $primaryHex);
            $highlights = self::lines($reservation['hotel_highlights'] ?? null);
            if ($highlights) {
                $section->addText('Datos destacables:', ['bold' => true, 'size' => 9]);
                foreach ($highlights as $line) {
                    $section->addListItem($line, 0, ['size' => 9]);
                }
            }
            $section->addTextBreak(1);
        }

        // ---- Traslados -----------------------------------------------------------
        if (!empty($reservation['svc_transfers'])) {
            self::heading($section, 'Traslados', $primaryHex, $accentHex);
            $section->addText('Traslado de ida', ['bold' => true, 'size' => 9.5, 'color' => $primaryHex]);
            self::kvTable($section, [
                ['Origen', $reservation['transfer_in_origin'] ?? '—'],
                ['Destino', $reservation['transfer_in_destination'] ?? '—'],
                ['Fecha', format_date_es($reservation['transfer_in_date'] ?? null)],
                ['Horario estimado', $reservation['transfer_in_time'] ?? '—'],
                ['Operador', $reservation['transfer_in_operator'] ?? '—'],
                ['Contacto', $reservation['transfer_in_contact'] ?? '—'],
            ], $primaryHex);
            $section->addText('Traslado de regreso', ['bold' => true, 'size' => 9.5, 'color' => $primaryHex]);
            self::kvTable($section, [
                ['Origen', $reservation['transfer_out_origin'] ?? '—'],
                ['Destino', $reservation['transfer_out_destination'] ?? '—'],
                ['Fecha', format_date_es($reservation['transfer_out_date'] ?? null)],
                ['Horario estimado', $reservation['transfer_out_time'] ?? '—'],
                ['Operador', $reservation['transfer_out_operator'] ?? '—'],
                ['Contacto', $reservation['transfer_out_contact'] ?? '—'],
            ], $primaryHex);
            $section->addTextBreak(1);
        }

        // ---- Actividades ----------------------------------------------------------
        if (!empty($reservation['svc_activities']) && !empty($reservation['activities'])) {
            self::heading($section, 'Actividades y tours incluidos', $primaryHex, $accentHex);
            $table = $section->addTable(['borderSize' => 4, 'borderColor' => 'e3e8e7', 'cellMargin' => 60]);
            $table->addRow();
            foreach (['Actividad', 'Fecha', 'Hora', 'Notas'] as $h) {
                $table->addCell(2500)->addText($h, ['bold' => true, 'size' => 9, 'color' => $primaryHex]);
            }
            foreach ($reservation['activities'] as $act) {
                $table->addRow();
                $table->addCell(2500)->addText($act['name'] ?? '', ['size' => 9]);
                $table->addCell(2500)->addText(format_date_es($act['activity_date'] ?? null), ['size' => 9]);
                $table->addCell(2500)->addText($act['activity_time'] ?? '—', ['size' => 9]);
                $table->addCell(2500)->addText($act['notes'] ?? '—', ['size' => 9]);
            }
            $section->addTextBreak(1);
        }

        // ---- Seguro -----------------------------------------------------------------
        if (!empty($reservation['svc_insurance'])) {
            self::heading($section, 'Seguro de viaje', $primaryHex, $accentHex);
            self::kvTable($section, [
                ['Aseguradora', $reservation['insurance_provider'] ?? '—'],
                ['Telefono de asistencia', $reservation['insurance_phone'] ?? '—'],
                ['No. de poliza', $reservation['insurance_policy'] ?? '—'],
            ], $primaryHex);
            $section->addTextBreak(1);
        }

        // ---- Notas importantes -------------------------------------------------------
        if (!empty($reservation['important_notes'])) {
            self::heading($section, 'Consideraciones importantes', $primaryHex, $accentHex);
            $section->addText($reservation['important_notes'], ['size' => 9.5]);
            $section->addTextBreak(1);
        }

        // ---- Politicas y documentos ----------------------------------------------------
        self::heading($section, 'Politicas principales', $primaryHex, $accentHex);
        $policiesDefault = "Cancelaciones: aplican cargos segun la politica del proveedor.\nModificaciones: sujetas a disponibilidad y cargos adicionales.\nNo Show: en caso de no presentarse, no habra reembolso.\nDocumentacion: es responsabilidad del pasajero contar con documentos vigentes.";
        foreach (self::lines($settings['policies_text'] ?? $policiesDefault) as $line) {
            $section->addListItem($line, 0, ['size' => 9]);
        }
        $section->addTextBreak(1);

        self::heading($section, 'Documentos recomendados', $primaryHex, $accentHex);
        foreach (['Pasaporte / identificacion oficial vigente', 'Pase de abordar', 'Confirmacion de hotel (este documento)', 'Tarjeta bancaria', 'Comprobante de seguro de viaje'] as $line) {
            $section->addListItem($line, 0, ['size' => 9]);
        }
        $section->addTextBreak(1);

        // ---- Contactos -----------------------------------------------------------------
        self::heading($section, 'Contactos importantes', $primaryHex, $accentHex);
        self::kvTable($section, [
            ['Travel Partner (WhatsApp 24/7)', $settings['whatsapp_phone'] ?? '—'],
            ['Emergencias', $settings['emergency_phone'] ?? '—'],
            ['Aerolinea — ' . $airlineName, $airlinePhone],
            ['Hotel — ' . $hotelName, $hotelPhone],
        ], $primaryHex);

        $section->addTextBreak(1);
        $footer = $section->addTextRun(['alignment' => Jc::CENTER]);
        $footer->addText('¡Gracias por viajar con nosotros! ', ['bold' => true, 'color' => $primaryHex, 'size' => 10]);
        $footer->addText($settings['footer_note'] ?? '', ['size' => 9, 'color' => '555555']);

        $filename = 'Confirmacion_' . sanitize_filename((string) ($reservation['folio'] ?? 'reserva')) . '.docx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save('php://output');
        exit;
    }

    private static function heading($section, string $text, string $primaryHex, string $accentHex): void
    {
        $section->addText(strtoupper($text), ['bold' => true, 'size' => 11, 'color' => $primaryHex], ['borderBottomSize' => 12, 'borderBottomColor' => $accentHex, 'spaceAfter' => 120]);
    }

    /**
     * @param array<int, array{0:string,1:?string}> $rows
     */
    private static function kvTable($section, array $rows, string $primaryHex): void
    {
        $table = $section->addTable(['borderSize' => 0, 'cellMargin' => 40]);
        foreach ($rows as [$label, $value]) {
            $table->addRow();
            $table->addCell(3200)->addText($label, ['size' => 9, 'color' => '6b7b7e']);
            $table->addCell(5800)->addText($value !== '' ? $value : '—', ['size' => 9, 'bold' => true, 'color' => '1c2b2e']);
        }
    }

    private static function lines(?string $text): array
    {
        if (empty($text)) {
            return [];
        }
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text))));
    }
}
