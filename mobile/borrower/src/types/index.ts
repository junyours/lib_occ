export interface Borrower {
  id: number;
  name: string;
  email: string;
  role: string;
}

export interface LoginResponse {
  token: string;
  borrower: Borrower;
}

export interface ApiError {
  message: string;
}