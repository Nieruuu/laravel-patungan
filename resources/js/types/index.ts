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

/** An item on the shared bill, with the ids of everyone who ate it. */
export type PickableItem = Item & {
    pickedBy: number[];
};

/** Someone on the bill and what they owe, as the server worked it out. */
export type ParticipantTotal = {
    id: number;
    name: string;
    total: number;
    /** The host counts as paid from the start. */
    isPaid: boolean;
};

/** Someone on the bill as the host page lists them. */
export type BillParticipant = ParticipantTotal & {
    isHost: boolean;
};
