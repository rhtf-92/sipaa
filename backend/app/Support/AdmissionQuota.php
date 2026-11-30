<?php

namespace App\Support;

use App\Models\MetaAdmision;
use App\Models\Postulante;

class AdmissionQuota
{
    public const FIELDS = ['proceso_admision_id', 'programa_estudio_id', 'sede_id', 'modalidad_admision_id', 'turno_id'];

    public static function lock(array $selection): ?MetaAdmision
    {
        return MetaAdmision::where(array_intersect_key($selection, array_flip(self::FIELDS)))->lockForUpdate()->first();
    }

    public static function release(Postulante $applicant): void
    {
        if ($applicant->estado === 'Anulado') {
            return;
        }
        $quota = self::lock($applicant->getAttributes());
        if ($quota && $quota->vacantes_ocupadas > 0) {
            $quota->decrement('vacantes_ocupadas');
        }
    }
}
