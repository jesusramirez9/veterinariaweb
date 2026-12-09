<?php

namespace App\Enums;

enum TipoCertificado: string
{
    case Viaje = 'viaje';
    case Vacunacion = 'vacunacion';
    case Quirurgico = 'quirurgico';
    case Eutanasia = 'eutanasia';
    case Microchip = 'microchip';

    public function label(): string
    {
        return match ($this) {
            self::Viaje => 'Certificado de salud para viaje',
            self::Vacunacion => 'Carnet de vacunación',
            self::Quirurgico => 'Consentimiento quirúrgico',
            self::Eutanasia => 'Consentimiento de eutanasia',
            self::Microchip => 'Constancia de microchip',
        };
    }

    public function cuerpo(): string
    {
        return match ($this) {
            self::Viaje => 'Certifico que el paciente descrito fue examinado clínicamente y se encuentra sano, sin signos de enfermedad infectocontagiosa ni parasitaria. Cuenta con vacunación antirrábica vigente y es apto para viajar. Documento válido para el trámite ante SENASA.',
            self::Vacunacion => 'Registro de vacunas y desparasitaciones aplicadas al paciente, con lote, fecha de aplicación y fecha del próximo refuerzo.',
            self::Quirurgico => 'El propietario autoriza el procedimiento quirúrgico y la anestesia general, declara haber sido informado de los riesgos y alternativas, y acepta los costos estimados.',
            self::Eutanasia => 'El propietario solicita y autoriza la eutanasia humanitaria del paciente, declara haber sido informado del procedimiento y elige el destino de los restos.',
            self::Microchip => 'Se deja constancia de que el paciente porta un microchip identificador ISO 11784/11785, implantado y verificado en esta clínica.',
        };
    }
}
