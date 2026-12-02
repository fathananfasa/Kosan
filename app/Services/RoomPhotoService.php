<?php

namespace App\Services;

use App\Models\Room;
use App\Models\RoomPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class RoomPhotoService
{
    /**
     * @param  array<int, UploadedFile>  $photos
     */
    public function store(Room $room, array $photos): void
    {
        $sort = (int) $room->photos()->max('sort');

        foreach ($photos as $photo) {
            $room->photos()->create([
                'path' => $photo->store('rooms', 'public'),
                'sort' => ++$sort,
            ]);
        }
    }

    public function delete(RoomPhoto $photo): void
    {
        Storage::disk('public')->delete($photo->path);
        $photo->delete();
    }
}
