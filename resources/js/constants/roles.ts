export const ROLES = {
    ADMIN: 1,
    STUDENT: 2,
    RECEPTIONIST: 3,
    PROFESSOR: 4,
} as const;

export type RoleId = (typeof ROLES)[keyof typeof ROLES];
