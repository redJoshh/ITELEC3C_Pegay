export const contacts = [
  { icon: 'envelope-fill', label: 'Email', value: 'support@pegay.test', href: 'mailto:support@pegay.test' },
  { icon: 'telephone-fill', label: 'Phone', value: '+63 917 000 0000', href: 'tel:+639170000000' },
  { icon: 'facebook', label: 'Facebook', value: 'Pegay PH' },
  { icon: 'geo-alt-fill', label: 'Office', value: 'Frassati Building, UST, España Blvd., Sampaloc, Manila' },
  { icon: 'clock-fill', label: 'Support hours', value: 'Monday to Saturday, 8:00 AM to 8:00 PM' },
]

const recipient = {
  policies: [
    {
      title: 'Privacy policy',
      icon: 'shield-lock-fill',
      color: 'pg-green',
      items: [
        'We keep your name, email, phone number and the ID photo you uploaded so we can verify that you are a real person.',
        'Your location is only used when you press Use my location. It stays in your browser and is never saved on our servers.',
        'Vendors only see your name when you claim their food. They never see your email or ID.',
        'We do not sell or share your details with anyone outside Pegay.',
      ],
    },
    {
      title: 'Food safety policy',
      icon: 'egg-fried',
      color: 'pg-orange',
      items: [
        'Food on Pegay is surplus food given for free. Vendors are responsible for storing and handling it safely.',
        'Check the food before you eat it. If it looks or smells wrong, do not eat it and tell the vendor.',
        'If you have allergies, ask the vendor about the ingredients before you take the food.',
        'Pegay connects people with food but does not cook, store or inspect it.',
      ],
    },
  ],
  agreement: [
    ['Accepting the agreement', 'By creating an account you agree to this user agreement, our policies and the claiming rules. If you do not agree, please do not use Pegay.'],
    ['Who can use Pegay', 'You must give your real name and a valid ID. One person can only have one account.'],
    ['Claimed food', 'Food you claim is for you, your household or your organization. You may not sell it or trade it.'],
    ['Keeping your account safe', 'Keep your password and OTP codes private. You are responsible for anything done with your account.'],
    ['Restrictions and bans', 'Pegay may restrict or ban accounts that break the rules, give false details or treat vendors badly.'],
    ['Changes', 'We may update this agreement. We will tell you in the app when it changes. You can stop using Pegay at any time.'],
  ],
  rules: [
    {
      title: 'Before you claim',
      icon: 'search',
      items: ['Your ID must be verified before you can claim.', 'Only claim food you will really pick up.', 'Claim one listing at a time and finish it first.', 'Partners only listings stay locked until they open to everyone.'],
    },
    {
      title: 'After you claim',
      icon: 'person-walking',
      items: ['Go to the vendor before the pickup window closes.', 'If you cannot make it, cancel your claim so someone else can take the food.', 'Bring your own container or bag when the vendor asks for one.'],
    },
    {
      title: 'At the pickup',
      icon: 'bag-check',
      items: ['Ask the vendor for the 4-digit pickup code and enter it on the listing.', 'Be polite to the vendor and their staff.', 'The food is for you, your household or your organization. Do not sell it.'],
    },
  ],
  penalties: [
    { violation: 'First missed pickup', result: 'Restricted for 24 hours', color: 'warning' },
    { violation: 'Second missed pickup', result: 'Restricted for 48 hours', color: 'warning' },
    { violation: 'Third missed pickup', result: 'Permanently banned', color: 'danger' },
    { violation: 'Fake details or more than one account', result: 'Account may be banned', color: 'danger' },
    { violation: 'Selling claimed food or being rude to vendors', result: 'Account may be restricted or banned', color: 'danger' },
  ],
  note: 'A missed pickup means you claimed food but did not enter the pickup code before the window closed.',
  tip: 'For a problem with a pickup, call the vendor first. Their number is on the listing page.',
  questions: [
    ['How do I claim food?', 'Go to Available Now, open a listing and tap Claim this listing. Then walk to the vendor before the timer runs out.'],
    ['Where do I get the pickup code?', 'When you arrive, the vendor accepts your claim and tells you the 4-digit code. Enter it on the listing page to finish the pickup.'],
    ['Why is a listing locked?', 'It is in the partners only window, so linked charities can claim it first. Its details show when it opens to everyone.'],
    ['Can I cancel a claim?', 'Yes, before the pickup window closes. Open the listing and tap Cancel claim. The food opens up for others, and you cannot claim that same listing again.'],
    ['Why is my account restricted?', 'You claimed food but did not enter the pickup code before the window closed. Wait for the timer to end or ask the vendor to excuse it.'],
    ['How do I save a vendor?', 'Open one of their listings and tap Save vendor next to their name. You can see all saved vendors in the Saved tab.'],
    ['Why are the distances wrong?', 'Distances start from the Frassati Building, UST. Tap Use my location on Available Now to measure from where you are.'],
  ],
}

const charity = {
  policies: [
    {
      title: 'Privacy policy',
      icon: 'shield-lock-fill',
      color: 'pg-green',
      items: [
        'We keep your organization name, registration number and the permit you uploaded so we can verify that your charity is real.',
        'Vendors you link with see your organization name, service area, contact person and phone number. They never see your permit or email.',
        'Your regular pickup schedule is only shown to the vendor it is set with.',
        'We do not sell or share your details with anyone outside Pegay.',
      ],
    },
    {
      title: 'Food safety policy',
      icon: 'egg-fried',
      color: 'pg-orange',
      items: [
        'Food on Pegay is surplus food given for free. Vendors are responsible for storing and handling it safely until pickup.',
        'After pickup, your organization is responsible for keeping the food safe until it reaches the people you serve.',
        'Check the food when you collect it. If it looks or smells wrong, do not hand it out and tell the vendor.',
        'Ask the vendor about ingredients so you can warn people who have allergies.',
      ],
    },
  ],
  agreement: [
    ['Accepting the agreement', 'By creating a charity account you agree to this user agreement, our policies and the partner rules. If you do not agree, please do not use Pegay.'],
    ['Who can be a charity partner', 'You must be a real shelter, food bank or community organization with a valid permit. One organization can only have one account.'],
    ['Claimed food', 'Food you claim is for the people your organization serves. You may not sell it, trade it or keep it for personal use.'],
    ['Vendor partnerships', 'A vendor decides who their partners are. They can approve, decline or remove a link with your organization at any time.'],
    ['Keeping your account safe', 'Only your contact person should use this account. Your organization is responsible for anything done with it.'],
    ['Restrictions and bans', 'Pegay may restrict or ban organizations that miss pickups, give false details or treat vendors badly.'],
    ['Changes', 'We may update this agreement. We will tell you in the app when it changes. You can stop using Pegay at any time.'],
  ],
  rules: [
    {
      title: 'Before you claim',
      icon: 'search',
      items: ['Your permit must be verified before you can claim or link.', 'Ask a vendor to link with you. You get their food first only after they approve.', 'Only claim food your team can really pick up.', 'You can hold up to 3 listings at a time.'],
    },
    {
      title: 'After you claim',
      icon: 'person-walking',
      items: ['Send someone to the vendor before the pickup window closes.', 'If nobody can go, cancel your claim so someone else can take the food.', 'Bring enough containers or bags for the whole listing.'],
    },
    {
      title: 'At the pickup',
      icon: 'bag-check',
      items: ['Ask the vendor for the 4-digit pickup code and enter it on the listing.', 'Be polite to the vendor and their staff.', 'Give the food to the people you serve. Do not sell it.'],
    },
  ],
  penalties: [
    { violation: 'First missed pickup', result: 'Restricted for 24 hours', color: 'warning' },
    { violation: 'Second missed pickup', result: 'Restricted for 48 hours', color: 'warning' },
    { violation: 'Third missed pickup', result: 'Permanently banned', color: 'danger' },
    { violation: 'Fake permit or more than one account', result: 'Account may be banned', color: 'danger' },
    { violation: 'Selling claimed food or being rude to vendors', result: 'Account may be restricted or banned', color: 'danger' },
  ],
  note: 'A missed pickup means you claimed food but did not enter the pickup code before the window closed.',
  tip: 'For a problem with a pickup, call the vendor first. Their number is on the listing page.',
  questions: [
    ['How do we become a vendor\'s partner?', 'Go to Partners and tap Ask to link a vendor. The vendor sees your request and approves or declines it.'],
    ['What is the priority window?', 'For the first minutes after a vendor posts, only their linked charities can claim. After that the listing opens to everyone.'],
    ['Why is a listing locked for us?', 'It is in the priority window of a vendor you are not linked with yet. Its details show when it opens to everyone.'],
    ['What is a standing pickup?', 'It is a regular schedule, like daily at 7:00 PM, that tells the vendor when your team usually comes. Set it in Partners.'],
    ['Where do we get the pickup code?', 'The vendor accepts your claim, then tells you the 4-digit code at the counter. Enter it on the listing page to finish.'],
    ['Can we cancel a claim?', 'Yes, before the pickup window closes. Open the listing and tap Cancel claim. You cannot claim that same listing again.'],
    ['Why is our account restricted?', 'A claim was not finished with the pickup code before the window closed. Wait for the timer to end or ask the vendor to excuse it.'],
    ['How do we change our contact person?', 'Open Account Settings and go to the Contact Person tab.'],
  ],
}

const vendor = {
  policies: [
    {
      title: 'Privacy policy',
      icon: 'shield-lock-fill',
      color: 'pg-green',
      items: [
        'We keep your business name, phone, pickup location and the permit you uploaded so we can verify that your business is real.',
        'Your business name, phone, pickup location and description are shown on every listing you post.',
        'You see the name and phone number of whoever claims your food. Use them only for the pickup.',
        'We do not sell or share your details with anyone outside Pegay.',
      ],
    },
    {
      title: 'Food safety policy',
      icon: 'egg-fried',
      color: 'pg-orange',
      items: [
        'Only post food that is still safe to eat. Surplus means unsold, not spoiled.',
        'You are responsible for storing and handling the food safely until it is picked up.',
        'Say what the food is and mention common allergens, like nuts, eggs or seafood, in the description.',
        'If food goes bad before pickup, cancel the listing so nobody walks over for it.',
      ],
    },
  ],
  agreement: [
    ['Accepting the agreement', 'By creating a vendor account you agree to this user agreement, our policies and the vendor rules. If you do not agree, please do not use Pegay.'],
    ['Who can be a vendor', 'You must be a real canteen, carinderia, bakery or other food business with a valid permit. One business can only have one account.'],
    ['Food you post', 'Food on Pegay is given away for free. You may not ask for payment, tips or a purchase in exchange for it.'],
    ['Charity partnerships', 'You decide which charities are your partners. You can approve, decline or unlink a charity at any time.'],
    ['Keeping your account safe', 'Keep your password and OTP codes private. Your business is responsible for anything done with this account.'],
    ['Restrictions and bans', 'Pegay may restrict or ban vendors who post unsafe food, give false details or treat claimers badly.'],
    ['Changes', 'We may update this agreement. We will tell you in the app when it changes. You can stop using Pegay at any time.'],
  ],
  rules: [
    {
      title: 'When you post',
      icon: 'megaphone',
      items: ['Your permit must be verified before you can post.', 'Post the real food and the real number of servings.', 'Pick a pickup time you can stay open for.'],
    },
    {
      title: 'When someone claims',
      icon: 'person-walking',
      items: ['Accept the claim to hold the food for them.', 'Decline only for a real reason, like the food already ran out.', 'Do not cancel a listing while someone is on the way, unless the food is no longer safe.'],
    },
    {
      title: 'At the pickup',
      icon: 'bag-check',
      items: ['Tell the pickup code only to the person who came for the food.', 'Press Picked up yourself only when the food was really handed over.', 'Be polite, and never ask for money for the food.'],
    },
  ],
  penalties: [
    { violation: 'Cancelling often while a claimer is on the way', result: 'Account may be restricted', color: 'warning' },
    { violation: 'Marking food as picked up when it was not', result: 'Account may be restricted', color: 'warning' },
    { violation: 'Asking for payment for surplus food', result: 'Account may be banned', color: 'danger' },
    { violation: 'Posting spoiled or unsafe food', result: 'Account may be banned', color: 'danger' },
    { violation: 'Fake permit or more than one account', result: 'Account may be banned', color: 'danger' },
  ],
  note: 'Pegay reviews reports from charities and individuals before it restricts or bans a vendor.',
  tip: 'For a problem with a pickup, call the claimer first. Their number is on the Pickups page.',
  questions: [
    ['How do I post surplus food?', 'Press Post surplus on Home or My Food. Fill in the food and the servings, pick how long people can come, and it goes live right away.'],
    ['Who sees my food first?', 'Your charity partners, for the head start you chose (15 or 30 minutes). After that, everyone nearby can claim it.'],
    ['How does the pickup code work?', 'Accept the claim on the Pickups page. A 4-digit code shows up. Tell it to the claimer when they arrive, and they type it in their app.'],
    ['What if the claimer has no phone with them?', 'Press Picked up on the Pickups page and the pickup is finished from your side.'],
    ['What if the claimer never comes?', 'When the pickup time ends, the claim is marked Did not come and their account gets restricted. You do not need to do anything.'],
    ['Can I excuse someone who missed a pickup?', 'Yes. Open History, find the row marked Did not come and press Excuse. Their strike is removed.'],
    ['How do I cancel a listing?', 'Open it from Home or My Food and press Cancel this listing. On My Food you can also tick several and cancel them together.'],
    ['How do I add a charity partner?', 'Go to Partners. Approve a charity that asked to link, or press Link a charity to add a verified one yourself.'],
    ['What does First in line mean?', 'It marks your preferred partner. Press Move up the line on another partner to change the order.'],
  ],
}

export const help = { recipient, charity, vendor }
