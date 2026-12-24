<?php

namespace Database\Seeders;

use App\Models\Activity;
use Illuminate\Database\Seeder;

class ActivitySeeder extends Seeder
{
    public function run(): void
    {
        $image = 'https://assets.albiononline.com/uploads/media/default/media/';

        foreach ([
            ['Corrupted Dungeons', 'Осквернённые подземелья', 'A solo PvP/PvE activity with invasions and treasure.', 'Соло PvP/PvE активность с вторжениями игроков и сокровищами.', '638cc8a50d338716219900.jpg'],
            ['Roads of Avalon', 'Дороги Авалона', 'Winding routes for groups with resources, chests, and dungeons.', 'Извилистые дороги для групп, где можно найти ресурсы, сундуки и подземелья.', '5f1a0bc63f7a4421696362.jpg'],
            ['Hellgates 2v2', 'Адские врата 2 на 2', 'Intense 2v2 battles in fiery arenas combining PvP and PvE.', 'Напряжённые бои пар в огненных аренах, сочетающие PvP и PvE.', '5fbdcb936e6de125306799.jpg'],
        ] as $sort => [$name, $nameRu, $description, $descriptionRu, $file]) {
            Activity::create([
                'name' => $name,
                'name_ru' => $nameRu,
                'description' => $description,
                'description_ru' => $descriptionRu,
                'image' => $image.$file,
                'sort' => $sort,
            ]);
        }
    }
}
