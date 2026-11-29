<?php
// Einstellungen für das Abfahrten-Dashboard (Lennigstraße 8, Mainz).
// Wird nur von api.php geladen; direkter Aufruf im Browser wird blockiert.
if (!defined('ABFAHRTEN_APP')) {
  http_response_code(403);
  exit('Forbidden');
}

return [
  // Standort: Lennigstraße 8, 55118 Mainz (Neustadt) – per OpenStreetMap ermittelt
  'place_label' => 'Mainz Neustadt',
  'lat' => 50.0074563,
  'lon' => 8.2551516,

  // Haltestelle für die Anzeige
  'stop_name' => 'Lessingstraße',
  'stop_lat' => 50.006003,   // Lage der Haltestelle (Mittelpunkt der Livekarte)
  'stop_lon' => 8.255271,

  // ── Quelle 1: Transitous (kostenlos, ohne Schlüssel) ─────────────────────
  // Liefert den Fahrplan (DELFI-Daten). Für Mainz kommen dort derzeit KEINE Echtzeitdaten an.
  // Je Bahnsteig eine Richtungsgruppe (IDs stammen aus der Transitous-Haltestellensuche).
  'transitous_stops' => [
    'north' => 'de-DELFI_de:07315:32140:0:RiN',
    'south' => 'de-DELFI_de:07315:32140:0:RiS2',
  ],
  'group_titles' => [
    'south' => 'Richtung Hbf / Innenstadt / Bretzenheim / Laubenheim',
    'north' => 'Richtung Norden: Zollhafen / Mombach / Finthen / Ingelheim',
  ],
  // Nur wenn der RMV keinen Steig nennt: Zuordnung anhand des Fahrtziels
  'north_keywords' => ['Finthen', 'Zollhafen', 'Mombach', 'Ingelheim', 'Budenh', 'Gonsenheim', 'Waldschwimmbad'],

  // ── Quelle 2: RMV-Echtzeitdaten (kostenlos, mit persönlichem Schlüssel von opendata.rmv.de) ──
  // Ist das Feld leer oder die RMV-Schnittstelle nicht erreichbar, zeigt das Dashboard den Fahrplan (ohne Verspätungen).
  'rmv_access_id' => '16e00ad7-68ae-4769-8fdc-2b204670e2eb',
  'rmv_stop_id' => '3029069',            // "Mainz Lessingstraße" (RMV-Haltestellennummer)
  'rmv_north_track' => 'B',              // Steig B = Richtung Norden, alle anderen = Richtung Hbf/Innenstadt

  // ── Müllkalender: Entsorgungsbetrieb Mainz über das Portal "Müllmax" ─────
  // Die Seite holt die Termine für diese Adresse selbst (höchstens alle 12 Stunden).
  'waste_muellmax' => ['service' => 'Ebm', 'street' => 'Lennigstraße', 'house' => '8'],
  // Alternativ: Link zu einer iCal-Datei (.ics). Wird nur genutzt, wenn 'waste_muellmax' leer ist (= []).
  'waste_ics_url' => '',

  'departures_per_group' => 5,
];
