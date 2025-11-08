<?php

class Signal
{
    private const SIGNAL_FILE = 'signals.json';

    private static function cleanup(array $signals): array
    {
        $threshold = time() - 3600; // keep last hour
        foreach ($signals as $room => $data) {
            if (($data['updated_at'] ?? 0) < $threshold) {
                unset($signals[$room]);
            }
        }
        return $signals;
    }

    public static function saveOffer(string $room, string $clientId, array $offer, string $mode): array
    {
        return Storage::update(self::SIGNAL_FILE, function ($signals) use ($room, $clientId, $offer, $mode) {
            $signals = is_array($signals) ? $signals : [];
            $signals = self::cleanup($signals);
            $signals[$room] = $signals[$room] ?? [
                'mode' => $mode,
                'candidates' => [],
            ];
            $signals[$room]['offer'] = [
                'clientId' => $clientId,
                'description' => $offer,
            ];
            $signals[$room]['updated_at'] = time();
            return $signals;
        });
    }

    public static function readOffer(string $room): ?array
    {
        $signals = Storage::read(self::SIGNAL_FILE, []);
        $entry = $signals[$room] ?? null;
        if (!$entry || empty($entry['offer'])) {
            return null;
        }
        return $entry['offer'];
    }

    public static function saveAnswer(string $room, string $clientId, array $answer): array
    {
        return Storage::update(self::SIGNAL_FILE, function ($signals) use ($room, $clientId, $answer) {
            $signals = is_array($signals) ? $signals : [];
            if (!isset($signals[$room])) {
                throw new RuntimeException('Offer missing.');
            }
            $signals[$room]['answer'] = [
                'clientId' => $clientId,
                'description' => $answer,
            ];
            $signals[$room]['updated_at'] = time();
            return $signals;
        });
    }

    public static function readAnswer(string $room): ?array
    {
        $signals = Storage::read(self::SIGNAL_FILE, []);
        $entry = $signals[$room] ?? null;
        if (!$entry || empty($entry['answer'])) {
            return null;
        }
        return $entry['answer'];
    }

    public static function addCandidate(string $room, string $role, array $candidate): array
    {
        $allowedRoles = ['offerer', 'answerer'];
        if (!in_array($role, $allowedRoles, true)) {
            throw new InvalidArgumentException('Invalid candidate role.');
        }
        return Storage::update(self::SIGNAL_FILE, function ($signals) use ($room, $role, $candidate) {
            $signals = is_array($signals) ? $signals : [];
            if (!isset($signals[$room])) {
                throw new RuntimeException('Signal room not found.');
            }
            $signals[$room]['candidates'][$role] = $signals[$room]['candidates'][$role] ?? [];
            $signals[$room]['candidates'][$role][] = $candidate;
            $signals[$room]['updated_at'] = time();
            return $signals;
        });
    }

    public static function getCandidates(string $room, string $role): array
    {
        $signals = Storage::read(self::SIGNAL_FILE, []);
        $entry = $signals[$room] ?? null;
        if (!$entry) {
            return [];
        }
        return $entry['candidates'][$role] ?? [];
    }

    public static function clearRoom(string $room): void
    {
        Storage::update(self::SIGNAL_FILE, function ($signals) use ($room) {
            $signals = is_array($signals) ? $signals : [];
            unset($signals[$room]);
            return $signals;
        });
    }
}
