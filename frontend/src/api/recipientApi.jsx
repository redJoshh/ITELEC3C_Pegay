import { cancelClaim, claimListing, getListing, getListings, getMyClaims, submitPickupCode } from './listings'

export const api = {
  listings: () => getListings(),
  listing: (id) => getListing(id),
  myClaims: () => getMyClaims(),
  claim: (id) => claimListing(id),
  cancel: (id) => cancelClaim(id),
  verifyCode: (id, code) => submitPickupCode(id, code),
}
