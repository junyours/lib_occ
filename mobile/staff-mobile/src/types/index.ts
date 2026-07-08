export interface Staff {
  id: number;
  user_id: number;
  name: string;
  email: string;
  reference_code: string;
  phone: string;
  department: string;
  library_role: string;
}

export interface LoginResponse {
  token: string;
  staff: Staff;
}