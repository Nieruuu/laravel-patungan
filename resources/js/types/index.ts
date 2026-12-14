export type FlashToast = {
    type: 'success' | 'info' | 'warning' | 'error';
    message: string;
};

export type BillStatus = 'processing' | 'review' | 'open' | 'locked';

/** One portion on the receipt, as the server sends it. */
export type Item = {
    id: number;
    name: string;
    price: number;
};
