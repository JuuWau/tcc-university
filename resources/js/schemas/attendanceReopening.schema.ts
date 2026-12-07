import { z } from 'zod';

export function createAttendanceReopeningSchema(
    reasons: Record<string, string>,
) {
    return z
        .object({
            reason: z.preprocess(
                (value) => value ?? '',
                z
                    .string()
                    .trim()
                    .min(1, 'Selecione o motivo da reabertura.')
                    .refine(
                        (value) => !value || Object.hasOwn(reasons, value),
                        'Selecione um motivo válido para a reabertura.',
                    ),
            ),
            details: z
                .string()
                .trim()
                .max(1000, 'A justificativa deve conter até 1000 caracteres.'),
        })
        .refine(({ reason, details }) => reason !== 'other' || details !== '', {
            message: 'Descreva o motivo ao selecionar Outro.',
            path: ['details'],
        });
}
