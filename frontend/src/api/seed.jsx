const minutesFromNow = (minutes) => new Date(Date.now() + minutes * 60 * 1000).toISOString()

const vendors = [
  ['Green Leaf Bakery', '+63 917 555 1001', 'Lacson Street, Sampaloc, Manila', 'Neighborhood bakery with fresh pandesal every morning and evening.', 14.6104, 120.9921],
  ['Corner Deli Market', '+63 917 555 1002', 'Dapitan Street, Sampaloc, Manila', 'Small grocery with deli meats and ready-to-eat meals.', 14.6131, 120.9876],
  ['Sunrise Grocery', '+63 917 555 1003', 'España Boulevard, Sampaloc, Manila', 'Fruits, vegetables and pantry goods.', 14.6078, 120.9902],
  ['Brats Cafeteria', '+63 917 555 1004', 'P. Noval Street, Sampaloc, Manila', 'Student cafeteria with ulam and rice meals all day.', 14.6087, 120.9855],
  ['Ilars Tapsilogan', '+63 935 764 9652', 'Lacson Ave. corner Florentino St., Sampaloc, Manila', 'One of the best tapsilogans in town. Known for our free extra rice pag student ka.', 14.6112, 120.9908],
  ["Enrico's Eatery", '+63 917 555 1006', 'Maceda Street, Sampaloc, Manila', 'Home-style Filipino carinderia.', 14.6069, 120.9884],
  ['Dorm ni Ate Ryujin', '+63 917 555 1007', 'Earnshaw Street, Sampaloc, Manila', 'Dorm kitchen that shares extra meals with students.', 14.6123, 120.9861],
]

function listing(id, vendorId, foodName, description, notes, quantity, postedMinutesAgo, charityWindow, closesInMinutes) {
  return {
    listing_id: id,
    vendor_id: vendorId,
    food_name: foodName,
    food_description: description,
    notes,
    quantity,
    listing_photo_url: null,
    pickup_start: minutesFromNow(-postedMinutesAgo),
    pickup_end: minutesFromNow(closesInMinutes),
    charity_window: charityWindow,
    listing_status: 'active',
    created_at: minutesFromNow(-postedMinutesAgo),
  }
}

export function createSeed() {
  return {
    roles: [
      { role_id: 1, role_name: 'admin' },
      { role_id: 2, role_name: 'vendor' },
      { role_id: 3, role_name: 'charity' },
      { role_id: 4, role_name: 'recipient' },
    ],

    users: [
      { user_id: 1, role_id: 4, full_name: 'Donjan Cagurangan', email: 'recipient@pegay.test', password: 'password', phone_number: '+63 912 345 6789', picture_with_id: 'student-id.jpg', avatar: null, is_verified: true, is_active: true, created_at: '2020-05-12T08:00:00.000Z' },
      { user_id: 2, role_id: 3, full_name: 'Lauryan Amigo', email: 'charity@pegay.test', password: 'password', phone_number: '+63 917 482 1356', picture_with_id: 'permit.jpg', avatar: null, is_verified: true, is_active: true, created_at: '2026-06-01T08:00:00.000Z' },
      { user_id: 3, role_id: 4, full_name: 'Guill Domingo', email: 'restricted@pegay.test', password: 'password', phone_number: '+63 918 654 7291', picture_with_id: 'student-id.jpg', avatar: null, is_verified: true, is_active: true, created_at: '2026-01-10T08:00:00.000Z' },
      { user_id: 4, role_id: 3, full_name: 'Karl Atienza', email: 'helpinghands@pegay.test', password: 'password', phone_number: '+63 905 731 2849', picture_with_id: 'permit.jpg', avatar: null, is_verified: true, is_active: true, created_at: '2026-03-01T08:00:00.000Z' },
      ...vendors.map((vendor, i) => ({
        user_id: 10 + i,
        role_id: 2,
        full_name: i === 0 ? 'Jarvey Cabillo' : vendor[0],
        email: `vendor${i + 1}@pegay.test`,
        password: 'password',
        phone_number: vendor[1],
        picture_with_id: 'permit.jpg',
        avatar: null,
        is_verified: true,
        is_active: true,
        created_at: '2026-01-01T08:00:00.000Z',
      })),
    ],

    otps: [],
    sessions: [],

    vendor_profiles: vendors.map((vendor, i) => ({
      vendor_id: i + 1,
      user_id: 10 + i,
      vendor_name: vendor[0],
      phone: vendor[1],
      address: vendor[2],
      description: vendor[3],
      lat: vendor[4],
      lng: vendor[5],
      is_verified: true,
      is_active: true,
    })),

    charity_profiles: [
      {
        charity_id: 1,
        user_id: 2,
        charity_name: 'Bayanihan Care Network',
        registration_number: 'NGO-48213',
        organization_type: 'Registered nonprofit',
        service_area: 'Sampaloc, Manila',
        contact_role: 'Operations Lead',
        is_verified: true,
        is_active: true,
      },
      {
        charity_id: 2,
        user_id: 4,
        charity_name: 'Helping Hands Philippines',
        registration_number: 'NGO-51907',
        organization_type: 'Community organization',
        service_area: 'Sampaloc, Manila',
        contact_role: 'Volunteer Lead',
        is_verified: true,
        is_active: true,
      },
    ],

    pick_ups: [
      { pick_up_id: 1, pick_up_mode: 'standing', days: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'], standing_pickup_start: '19:00', standing_pickup_end: '19:30' },
      { pick_up_id: 2, pick_up_mode: 'manual', days: [], standing_pickup_start: null, standing_pickup_end: null },
      { pick_up_id: 3, pick_up_mode: 'standing', days: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'], standing_pickup_start: '17:30', standing_pickup_end: '18:00' },
      { pick_up_id: 4, pick_up_mode: 'manual', days: [], standing_pickup_start: null, standing_pickup_end: null },
    ],

    vendor_charity_links: [
      { id: 1, vendor_id: 1, charity_id: 1, pick_up_id: 1, priority_order: 1 },
      { id: 2, vendor_id: 2, charity_id: 1, pick_up_id: 2, priority_order: 1 },
      { id: 3, vendor_id: 3, charity_id: 1, pick_up_id: 3, priority_order: 1 },
      { id: 4, vendor_id: 1, charity_id: 2, pick_up_id: 4, priority_order: null, pending: true },
    ],

    listings: [
      listing(1, 5, 'Tapa and Fried Rice', 'Tapa and Fried Rice. Bring your own container.', 'Magdala ka ng sarili mong baunan. Thank you!', 5, 60, 30, 10),
      listing(2, 6, 'Rice, Dinuguan and Menudo', 'Lots of rice available. Dinuguan and Menudo.', 'Good for around 10 people.', 10, 20, 15, 180),
      listing(3, 4, 'Sisig, Bopis and Igado', 'Lots of ulam left. Sisig, Bopis, Igado and more.', 'Ask for Kuya Ben at the counter.', 8, 30, 0, 180),
      listing(4, 1, 'Pandesal and Ensaymada', 'Pandesal and ensaymada, about 40 pieces.', 'Bring a bag.', 40, 5, 17, 90),
      listing(5, 3, 'Vegetables and Bread', 'Vegetables, bread and canned goods near their best-before date.', 'Use the side entrance.', 12, 10, 14, 60),
      listing(6, 7, 'Chicken Adobo Meals', 'Chicken adobo with rice, 6 packs.', 'Ring the bell at the gate.', 6, 1500, 0, -1400),
      listing(7, 1, 'Wheat Bread Loaves', '12 loaves of wheat bread.', 'Pick up at the back door.', 12, 2900, 0, -2800),
      listing(8, 2, 'Deli Sandwiches', 'Ham and cheese sandwiches, 10 pieces.', 'Ask the cashier.', 10, 300, 0, -60),
      listing(9, 1, 'Assorted Bread', 'Assorted bread from the afternoon batch, 20 pieces.', 'Bring a bag.', 20, 4300, 0, -4200),
      listing(10, 1, 'Spanish Bread', 'Spanish bread, 15 pieces.', 'Ask at the counter.', 15, 5800, 0, -5700),
      listing(11, 1, 'Cheese Rolls', 'Cheese rolls, 10 pieces.', 'Bring a bag.', 10, 1450, 0, -1350),
      listing(12, 1, 'Monay and Putok', 'Monay and putok, 8 pieces.', 'Ask at the counter.', 8, 100, 0, 120),
    ],

    claims: [
      { claim_id: 1, user_id: 1, listing_id: 6, claimed_at: minutesFromNow(-1490), picked_up_at: minutesFromNow(-1450), rejected: false, pickup_code: '4821', pickup_code_expiration: 0 },
      { claim_id: 2, user_id: 2, listing_id: 7, claimed_at: minutesFromNow(-2890), picked_up_at: minutesFromNow(-2850), rejected: false, pickup_code: '7310', pickup_code_expiration: 0 },
      { claim_id: 3, user_id: 3, listing_id: 8, claimed_at: minutesFromNow(-290), picked_up_at: null, rejected: false, pickup_code: '5532', pickup_code_expiration: 0 },
      { claim_id: 4, user_id: 2, listing_id: 9, claimed_at: minutesFromNow(-4290), picked_up_at: minutesFromNow(-4250), rejected: false, pickup_code: '2204', pickup_code_expiration: 0 },
      { claim_id: 5, user_id: 1, listing_id: 10, claimed_at: minutesFromNow(-5790), picked_up_at: minutesFromNow(-5750), rejected: false, pickup_code: '9017', pickup_code_expiration: 0 },
      { claim_id: 6, user_id: 4, listing_id: 12, claimed_at: minutesFromNow(-15), picked_up_at: null, rejected: false, pickup_code: '6148', pickup_code_expiration: 0 },
    ],

    follows: [{ follow_id: 1, user_id: 1, vendor_id: 5 }],

    notifications: [
      { notification_id: 1, notification_name: 'New listings from linked vendors' },
      { notification_id: 2, notification_name: 'Priority window closing soon' },
      { notification_id: 3, notification_name: 'Pickup confirmation' },
      { notification_id: 4, notification_name: 'Weekly redirected-meals summary' },
      { notification_id: 5, notification_name: 'New claim on your listing', role: 'vendor' },
      { notification_id: 6, notification_name: 'Charity window ended with no claim', role: 'vendor' },
      { notification_id: 7, notification_name: 'Pickup confirmation', role: 'vendor' },
      { notification_id: 8, notification_name: 'Weekly redirected-meals summary', role: 'vendor' },
    ],

    notification_preferences: [
      { preference_id: 1, user_id: 2, notification_id: 1, is_subscribed: true },
      { preference_id: 2, user_id: 2, notification_id: 2, is_subscribed: true },
      { preference_id: 3, user_id: 2, notification_id: 3, is_subscribed: false },
      { preference_id: 4, user_id: 2, notification_id: 4, is_subscribed: true },
      { preference_id: 5, user_id: 10, notification_id: 5, is_subscribed: true },
      { preference_id: 6, user_id: 10, notification_id: 6, is_subscribed: true },
      { preference_id: 7, user_id: 10, notification_id: 7, is_subscribed: false },
      { preference_id: 8, user_id: 10, notification_id: 8, is_subscribed: true },
    ],
  }
}
