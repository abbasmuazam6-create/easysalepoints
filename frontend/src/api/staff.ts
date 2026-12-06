import api from './index';

export interface StaffType {
  id: number;
  name: string;
  slug: string;
  role_id: number | null;
  role?: { id: number; name: string; slug: string } | null;
  is_active: boolean;
}

export interface StaffMember {
  id: number;
  name: string;
  father_name?: string | null;
  staff_type_id: number | null;
  type?: { id: number; name: string } | null;
  phone?: string | null;
  cnic?: string | null;
  address?: string | null;
  joining_date?: string | null;
  monthly_salary: number | string;
  is_active: boolean;
  notes?: string | null;
  photo_url?: string | null;
  username?: string | null;
  app_login?: boolean;
}

export interface StaffSettings {
  deductions_enabled: boolean;
  deduct_absent_days: boolean;
  deduct_half_days: boolean;
  half_day_value: number;
  paid_leaves_per_month: number;
  unmarked_days_as: 'present' | 'absent';
  day_rate_basis: 'fixed' | 'month_days';
  day_rate_days: number;
  deduct_advances_automatically: boolean;
  record_as_expense: boolean;
  salary_expense_category: string;
  advance_expense_category: string;
}

export interface Payslip {
  id: number;
  staff_member_id: number;
  period: string;
  basic_salary: string | number;
  days_in_period: number;
  present_days: number;
  absent_days: number;
  half_days: number;
  leave_days: number;
  absent_deduction: string | number;
  advance_deduction: string | number;
  bonus: string | number;
  other_deduction: string | number;
  net_salary: string | number;
  paid_amount: string | number;
  status: 'draft' | 'partial' | 'paid' | 'cancelled';
  notes?: string | null;
  member?: { id: number; name: string; phone?: string | null; type?: { id: number; name: string } | null } | null;
  payments?: Array<{ id: number; amount: string | number; paid_on: string; payment_method: string; reference?: string | null }>;
}

export const staffApi = {
  // Types & roles
  getTypes: () => api.get('/staff/types'),
  getRoles: () => api.get('/staff/roles'),
  createType: (data: Partial<StaffType>) => api.post('/staff/types', data),
  updateType: (id: number, data: Partial<StaffType>) => api.put(`/staff/types/${id}`, data),
  deleteType: (id: number) => api.delete(`/staff/types/${id}`),

  // Members
  getMembers: (params?: Record<string, any>) => api.get('/staff/members', { params }),
  createMember: (data: Record<string, any>) => api.post('/staff/members', data),
  updateMember: (id: number, data: Record<string, any>) => api.put(`/staff/members/${id}`, data),
  deleteMember: (id: number) => api.delete(`/staff/members/${id}`),
  uploadPhoto: (id: number, file: File) => {
    const form = new FormData();
    form.append('photo', file);
    return api.post(`/staff/members/${id}/photo`, form, { headers: { 'Content-Type': 'multipart/form-data' } });
  },

  // Attendance
  getDay: (date: string) => api.get('/staff/attendance/day', { params: { date } }),
  saveDay: (date: string, records: any[]) => api.post('/staff/attendance/day', { date, records }),
  getMonthly: (period: string) => api.get('/staff/attendance/monthly', { params: { period } }),

  // Salaries
  getSettings: () => api.get('/staff/settings'),
  saveSettings: (settings: Partial<StaffSettings>) => api.put('/staff/settings', { settings }),
  getPayslips: (period: string) => api.get('/staff/payslips', { params: { period } }),
  generate: (period: string) => api.post('/staff/payslips/generate', { period }),
  updatePayslip: (id: number, data: { bonus?: number; other_deduction?: number; notes?: string | null }) => api.put(`/staff/payslips/${id}`, data),
  payPayslip: (id: number, data: { amount: number; payment_method?: string; reference?: string | null; paid_on?: string }) =>
    api.post(`/staff/payslips/${id}/pay`, data),
  deletePayslip: (id: number) => api.delete(`/staff/payslips/${id}`),

  // Advances
  getAdvances: (params?: Record<string, any>) => api.get('/staff/advances', { params }),
  createAdvance: (data: { staff_member_id: number; amount: number; date?: string; payment_method?: string; notes?: string | null }) =>
    api.post('/staff/advances', data),
  deleteAdvance: (id: number) => api.delete(`/staff/advances/${id}`),
};

export const ATTENDANCE_STATUSES = [
  { key: 'present', label: 'Present', short: 'P', cls: 'bg-green-100 text-green-700 border-green-300' },
  { key: 'absent', label: 'Absent', short: 'A', cls: 'bg-red-100 text-red-700 border-red-300' },
  { key: 'half_day', label: 'Half day', short: 'H', cls: 'bg-amber-100 text-amber-700 border-amber-300' },
  { key: 'leave', label: 'Leave', short: 'L', cls: 'bg-blue-100 text-blue-700 border-blue-300' },
  { key: 'off', label: 'Off', short: 'O', cls: 'bg-gray-100 text-gray-600 border-gray-300' },
];

export function todayIso(): string {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

export function monthIso(offset = 0): string {
  const d = new Date();
  d.setDate(1);
  d.setMonth(d.getMonth() + offset);
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
}

export function monthLabel(period: string): string {
  const [y, m] = period.split('-').map(Number);
  return new Date(y, m - 1, 1).toLocaleDateString('en-PK', { month: 'long', year: 'numeric' });
}
