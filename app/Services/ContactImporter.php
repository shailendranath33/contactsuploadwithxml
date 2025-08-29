<?php

namespace App\Services;

use App\Models\Contact;
use Illuminate\Support\Facades\DB;
use Exception;

class ContactImporter
{
    protected $chunkSize = 500; // adjust as needed

    /**
     * Import using XMLReader (streaming). Falls back to SimpleXML if XMLReader fails.
     * Returns array: ['inserted'=>int, 'skipped'=>int]
     */
    public function importFromFile(string $path): array
    {
        if (!file_exists($path)) {
            throw new Exception("File does not exist: {$path}");
        }

        // Try streaming parser
        if (class_exists(\XMLReader::class)) {
            return $this->importUsingXmlReader($path);
        }

        // Fallback
        return $this->importUsingSimpleXml($path);
    }

    protected function importUsingXmlReader(string $path): array
    {
        $reader = new \XMLReader();
        if (!$reader->open($path)) {
            throw new Exception("Failed to open XML file: {$path}");
        }

        $buffer = [];
        $inserted = 0;
        $totalProcessed = 0;

        while ($reader->read()) {
            if ($reader->nodeType == \XMLReader::ELEMENT && $reader->localName === 'contact') {
                $node = $reader->readOuterXML();
                $simple = simplexml_load_string($node, 'SimpleXMLElement', LIBXML_NOCDATA);
                if ($simple === false) {
                    continue;
                }

                $name  = isset($simple->name)  ? trim((string) $simple->name)  : null;
                $phone = isset($simple->phone) ? (string) $simple->phone : null;

                if (empty($name) || empty($phone)) {
                    $totalProcessed++;
                    continue;
                }

                $buffer[] = [
                    'name'       => $name,
                    'phone'      => $phone,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                // insert / upsert chunk
                if (count($buffer) >= $this->chunkSize) {
                    $res = $this->insertChunk($buffer);
                    $inserted += $res['inserted'];
                    $buffer = [];
                }

                $totalProcessed++;
            }
        }

        // last buffer
        if (!empty($buffer)) {
            $res = $this->insertChunk($buffer);
            $inserted += $res['inserted'];
        }

        $reader->close();

        return [
            'inserted' => $inserted,
            'skipped'  => $totalProcessed - $inserted,
        ];
    }

    protected function importUsingSimpleXml(string $path): array
    {
        libxml_use_internal_errors(true);
        $content = file_get_contents($path);
        $xml = simplexml_load_string($content, 'SimpleXMLElement', LIBXML_NOCDATA);
        if ($xml === false) {
            throw new Exception('Invalid XML file (SimpleXML failed).');
        }

        $items = [];
        foreach ($xml->contact as $c) {
            $name  = isset($c->name)  ? trim((string) $c->name)  : null;
            $phone = isset($c->phone) ? (string) $c->phone : null;

            if (empty($name) || empty($phone)) {
                continue;
            }

            $items[] = [
                'name'       => $name,
                'phone'      => $phone,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        $inserted = 0;
        $chunks = array_chunk($items, $this->chunkSize);
        foreach ($chunks as $chunk) {
            $res = $this->insertChunk($chunk);
            $inserted += $res['inserted'];
        }

        return [
            'inserted' => $inserted,
            'skipped'  => count($items) - $inserted,
        ];
    }

    /**
     * Insert chunk safely — avoids unique violation by pre-checking phones.
     * Returns ['inserted'=>int]
     */
    protected function insertChunk(array $rows): array
    {
        if (empty($rows)) return ['inserted' => 0];

        // get all phones in this chunk
        $phones = array_values(array_unique(array_column($rows, 'phone')));

        // existing
        $existingPhones = Contact::whereIn('phone', $phones)->pluck('phone')->all();

        // filter out existing
        $toInsert = array_filter($rows, function ($r) use ($existingPhones) {
            return !in_array($r['phone'], $existingPhones, true);
        });

        $inserted = 0;
        if (!empty($toInsert)) {
            // use transaction + chunk insert to be safe
            DB::beginTransaction();
            try {
                Contact::insert(array_values($toInsert));
                $inserted = count($toInsert);
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                // if it failed due to race-condition/unique-violation, best-effort fallback: try single inserts
                foreach ($toInsert as $row) {
                    try {
                        Contact::create([
                            'name'  => $row['name'],
                            'phone' => $row['phone'],
                        ]);
                        $inserted++;
                    } catch (\Exception $ex) {
                        // skip duplicates/errors
                    }
                }
            }
        }

        return ['inserted' => $inserted];
    }
}
