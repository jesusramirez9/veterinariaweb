<?php

namespace App\Services\Fake;

use App\Contracts\VideoLlamada;
use App\Models\Cita;

class FakeVideoLlamada implements VideoLlamada
{
    public function sala(Cita $cita): string
    {
        return 'https://video.example.test/huellas/cita-'.$cita->id;
    }
}
