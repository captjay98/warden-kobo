<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

/** The escrow events of design 6.1. Each (state, event) pair the TransitionTable does not list is illegal. */
enum EscrowEvent: string
{
    case Approve = 'approve';
    case RejectDraft = 'reject_draft';
    case DraftExpired = 'draft_expired';
    case Dispatch = 'dispatch';
    case Cancel = 'cancel';
    case DispatchExpired = 'dispatch_expired';
    case Arrive = 'arrive';
    case TransitExpired = 'transit_expired';
    case Release = 'release';
    case PickupExpired = 'pickup_expired';
    case RejectParcel = 'reject_parcel';
    case Dispute = 'dispute';
    case ReturnLogged = 'return_logged';
    case ReturnExpired = 'return_expired';
    case SellerConfirm = 'seller_confirm';
    case CollectionExpired = 'collection_expired';
    case SellerContest = 'seller_contest';
    case Resolve = 'resolve';
    case PaymentBlocked = 'payment_blocked';
    /** Row 18: the buyer's reject at arrival with no return leg; everything goes back to the buyer. */
    case RejectNoReturn = 'reject_no_return';
}
