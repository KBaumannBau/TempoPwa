// Calls of the staff master data (/api/office/staff; tag "Office Staff", right staff.manage).
// Rejections carry a code; the texts are in admin/api.ts (failureText).

import type { components } from '../api/generated/schema';
import { call } from '../auth/api';

type Schemas = components['schemas'];
export type Employee = Schemas['StaffMember'];
export type WorkingTime = Schemas['WorkingTimeView'];
export type EmploymentType = Employee['employmentType'];
export type NewEmployee = Schemas['StaffMember.NewEmployeeRequest'];
export type EmployeeChanges = Schemas['StaffMember.EmployeeChangesRequest'];
export type StaffLetter = Schemas['StaffMember.IssuedLetterView'];

export const staffApi = {
  list: () => call<Employee[]>('GET', '/api/office/staff'),
  create: (employee: NewEmployee) => call<Employee>('POST', '/api/office/staff', employee),
  change: (id: string, changes: EmployeeChanges) => call<Employee>('POST', `/api/office/staff/${id}`, changes),
  workingTime: (id: string, validFrom: string, employmentType: EmploymentType, weeklyHours: number | null) =>
    call<Employee>('POST', `/api/office/staff/${id}/working-time`, { validFrom, employmentType, weeklyHours } satisfies Schemas['StaffMember.WorkingTimeRequest']),
  sickNoteDayOne: (id: string, required: boolean) => call<Employee>('POST', `/api/office/staff/${id}/sick-note-day-one`, { required }),
  letter: (id: string) => call<StaffLetter>('POST', `/api/office/staff/${id}/letter`),
  lock: (id: string) => call<Employee>('POST', `/api/office/staff/${id}/lock`),
};
