export type Sport = 'Badminton' | 'Pickleball';

export type Role = 'member' | 'staff' | 'admin';

export type BookingStatus = 'Pending' | 'Confirmed' | 'Blocked' | 'Cancelled';

export type PaymentMethod = 'Cash' | 'GCash' | 'Card';

export type AvailabilityState = 'Available' | 'Pending' | 'Booked' | 'Closed';

export type AvailabilityCell = {
    court: string;
    time: string;
    state: AvailabilityState;
    rate: number;
};

export type Slot = {
    court: string;
    time: string;
};

export type Booking = {
    id: number;
    user_id: number | null;
    customer_name: string | null;
    customer_email: string | null;
    sport: Sport;
    booking_date: string;
    slots: Slot[];
    amount: number;
    status: BookingStatus;
    receipt_path: string | null;
    receipt_name: string | null;
    block_reason: string | null;
    created_at: string;
    updated_at: string;
};

export type Product = {
    id: number;
    name: string;
    category: string;
    price: number;
    active: boolean;
    created_at: string;
    updated_at: string;
};

export type PosSale = {
    id: number;
    staff_user_id: number | null;
    customer_name: string | null;
    payment_method: PaymentMethod;
    total: number;
    created_at: string | null;
    item_count: number;
    staff: { full_name: string } | null;
    items: {
        product_name: string;
        unit_price: number;
        quantity: number;
    }[];
};

export type PosSaleItem = {
    id: number;
    sale_id: number;
    product_id: string;
    product_name: string;
    unit_price: number;
    quantity: number;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    current_page: number;
    data: T[];
    first_page_url: string;
    from: number | null;
    last_page: number;
    last_page_url: string;
    links: PaginationLink[];
    next_page_url: string | null;
    path: string;
    per_page: number;
    prev_page_url: string | null;
    to: number | null;
    total: number;
};
