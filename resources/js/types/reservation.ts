export type ReservationStatus =
    | 'pending'
    | 'approved'
    | 'ready_for_pickup'
    | 'fulfilled'
    | 'rejected'
    | 'cancelled'
    | 'expired';

export type ReservationViewMode = 'student' | 'staff';

export type SchoolSummary = {
    id: number;
    name: string;
    code: string;
    organization_name?: string | null;
};

export type BookCatalogItem = {
    id: number;
    title: string;
    author: string | null;
    isbn: string | null;
    copies_count: number;
    available_copies_count: number;
    reservable_copies_count: number;
    has_active_reservation: boolean;
};

export type StudentReservation = {
    id: number;
    book_id: number;
    book_title: string;
    book_author: string | null;
    book_isbn: string | null;
    status: ReservationStatus;
    is_cancellable: boolean;
    requested_at: string | null;
    pickup_expires_at: string | null;
    allocated_copy_accession: string | null;
};

export type StaffReservation = StudentReservation & {
    student_name: string;
    student_email: string;
    reviewer_name: string | null;
    available_copies_count: number;
};

export type PaginatedList<T> = {
    data: T[];
    current_page: number;
    per_page: number;
    total: number;
};

export type ReservationFilters = {
    search: string;
    status: string;
};

export type ReservationsPageProps =
    | {
          mode: 'student';
          school: SchoolSummary;
          schools: SchoolSummary[];
          books: PaginatedList<BookCatalogItem>;
          reservations: PaginatedList<StudentReservation>;
          filters: ReservationFilters;
          errors?: Record<string, string>;
      }
    | {
          mode: 'staff';
          school: SchoolSummary;
          schools: SchoolSummary[];
          books: null;
          reservations: PaginatedList<StaffReservation>;
          filters: ReservationFilters;
          errors?: Record<string, string>;
      };
