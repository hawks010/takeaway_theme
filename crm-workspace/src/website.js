const f = (key, label, type = 'text', settings = {}) => ({ key, label, type, ...settings })
const textarea = (key, label) => f(key, label, 'textarea')
const check = (key, label) => f(key, label, 'checkbox')
const url = (key, label) => f(key, label, 'url')
const list = (key, label, fields) => f(key, label, 'list', { fields })
export const weekdays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']

export const sections = [
  { id: 'homepage', label: 'Homepage', group: 'Pages', fields: [
    f('hero_eyebrow', 'Intro label'), f('hero_title', 'Main heading'), textarea('hero_subtitle', 'Opening copy'),
    url('hero_image', 'Hero image URL'), f('hero_image_alt', 'Hero image description'), url('hero_background', 'Background image URL'),
    f('primary_cta_text', 'Main button label'), f('primary_cta_target', 'Main button destination'),
    f('secondary_cta_text', 'Second button label'), f('secondary_cta_target', 'Second button destination'),
    f('featured_title', 'Featured dishes heading'), textarea('featured_subtitle', 'Featured dishes copy'),
    f('about_title', 'About heading'), textarea('about_text', 'About copy'), url('about_image', 'About image URL'),
    f('why_direct_title', 'Reasons to order direct heading'), list('why_direct_cards', 'Reasons to order direct', [f('title', 'Heading'), textarea('text', 'Copy')]),
    f('bottom_cta_title', 'Closing heading'), textarea('bottom_cta_text', 'Closing copy'),
    f('bottom_cta_button_text', 'Closing button label'), f('bottom_cta_url', 'Closing button destination'),
    check('show_reviews', 'Show customer reviews'), check('show_postcode_checker', 'Show postcode checker'),
    check('show_open_status', 'Show open status'), check('show_trust_strip', 'Show trust highlights'),
    check('show_fulfilment_toggle', 'Show delivery and collection selector'),
    check('show_booking', 'Show booking section'), f('booking_title', 'Booking heading'), textarea('booking_text', 'Booking copy'),
    f('booking_cta_text', 'Booking button label'), f('booking_cta_target', 'Booking button destination'),
    check('show_newsletter', 'Show newsletter signup'), f('newsletter_title', 'Newsletter heading'), textarea('newsletter_text', 'Newsletter copy'),
  ] },
  { id: 'menu_page', label: 'Menu page', group: 'Pages', fields: [
    f('eyebrow', 'Intro label'), f('title', 'Page heading'), textarea('subtitle', 'Subtitle'), url('hero_image', 'Header image URL'),
    textarea('intro_text', 'Opening copy'), textarea('footer_text', 'Closing copy'),
    check('show_search', 'Show menu search'), check('show_postcode_checker', 'Show postcode checker'),
    check('show_dietary_filters', 'Show dietary filters'), check('show_allergen_filters', 'Show allergen filters'),
    check('show_popular_badges', 'Show popular tags'), check('show_sticky_basket', 'Show sticky basket'),
  ] },
  { id: 'contact_map', label: 'Contact and map', group: 'Pages', fields: [
    f('title', 'Page heading'), textarea('intro', 'Opening copy'), url('google_maps_url', 'Directions URL'),
    textarea('parking_note', 'Parking information'), textarea('accessibility_note', 'Access information'),
    check('booking_enabled', 'Show booking link'), f('booking_cta_text', 'Booking button label'),
    f('booking_target', 'Booking destination'), textarea('booking_note', 'Booking information'),
  ] },
  { id: 'delivery_collection', label: 'Delivery and collection', group: 'Pages', fields: [
    textarea('delivery_intro', 'Delivery copy'), textarea('collection_intro', 'Collection copy'),
    textarea('zone_summary', 'Areas served (display copy)'), f('min_order_text', 'Minimum order copy'),
    f('delivery_estimate_text', 'Delivery estimate'), f('collection_estimate_text', 'Collection estimate'),
    f('free_delivery_text', 'Free delivery copy'), textarea('paused_message', 'Ordering paused message'),
  ] },
  { id: 'business_info', label: 'Business details', group: 'Restaurant', fields: [
    f('business_name', 'Business name', 'text', { required: true }), f('trading_name', 'Trading name'),
    f('phone', 'Phone', 'tel', { required: true }), f('email', 'Email', 'email', { required: true }),
    f('whatsapp', 'WhatsApp', 'tel'), f('address_1', 'Street address', 'text', { required: true }),
    f('address_2', 'Address line 2'), f('town', 'Town or city'), f('county', 'County'),
    f('postcode', 'Postcode', 'text', { required: true }), f('country', 'Country'),
    f('company_number', 'Company number'), f('vat_number', 'VAT number'),
    f('hygiene_rating', 'Food hygiene rating'), url('hygiene_authority_url', 'Food hygiene listing'),
  ] },
  { id: 'opening_times', label: 'Opening hours', group: 'Restaurant', fields: [f('days', 'Weekly hours', 'hours'), textarea('temporary_closure_message', 'Closure message')] },
  { id: 'branding', label: 'Brand and navigation', group: 'Restaurant', fields: [
    url('logo', 'Logo URL'), f('logo_alt', 'Logo description'), f('accent', 'Website accent colour', 'color'),
    list('links', 'Header links', [f('text', 'Label'), f('href', 'Destination')]),
  ] },
  { id: 'reviews', label: 'Reviews', group: 'Storefront', fields: [
    f('title', 'Section heading'), textarea('subtitle', 'Section copy'),
    check('show_google_link', 'Show Google link'), check('show_tripadvisor_link', 'Show TripAdvisor link'),
    list('items', 'Review entries', [f('name', 'Name'), textarea('quote', 'Review'), f('source', 'Source')]),
  ] },
  { id: 'offers', label: 'Offers', group: 'Storefront', fields: [
    list('items', 'Offer entries', [f('title', 'Title'), textarea('description', 'Copy'), url('image', 'Image URL'), f('cta_text', 'Button label'), f('cta_url', 'Button destination')]),
  ] },
  { id: 'social_links', label: 'Social links', group: 'Storefront', fields: [
    ...['Instagram', 'Facebook', 'TikTok', 'WhatsApp', 'Google', 'TripAdvisor', 'Twitter', 'YouTube'].map(label => url(label.toLowerCase(), label + ' URL')),
  ] },
  { id: 'footer', label: 'Footer', group: 'Storefront', fields: [
    url('logo', 'Footer logo URL'), textarea('text', 'Footer copy'),
    ...[['contact', 'contact details'], ['opening_times', 'opening hours'], ['social', 'social links'],
      ['hygiene', 'food hygiene rating'], ['google', 'Google link'], ['tripadvisor', 'TripAdvisor link'],
      ['legal_links', 'policy links'], ['allergen_link', 'allergen link'], ['accessibility_link', 'accessibility link']]
      .map(([key, label]) => check('show_' + key, 'Show ' + label)),
  ] },
  { id: 'banner', label: 'Announcement bar', group: 'Storefront', fields: [
    check('enabled', 'Show announcement'), f('title', 'Title'), textarea('message', 'Message'),
    f('cta_text', 'Button label'), f('cta_url', 'Button destination'), f('start', 'Start date', 'date'),
    f('end', 'End date', 'date'), check('dismissible', 'Can be dismissed'),
  ] },
  { id: 'popup', label: 'Pop-up', group: 'Storefront', fields: [
    check('enabled', 'Show pop-up'), f('title', 'Title'), textarea('message', 'Message'), url('image', 'Image URL'),
    f('cta_text', 'Button label'), f('cta_url', 'Button destination'), f('start', 'Start date', 'date'),
    f('end', 'End date', 'date'), check('dismissible', 'Can be dismissed'),
  ] },
  { id: 'policies', label: 'Policies', group: 'Storefront', fields: [
    ...[['privacy', 'Privacy policy'], ['cookies', 'Cookie policy'], ['terms', 'Terms and conditions'],
      ['refunds', 'Refunds and cancellations'], ['delivery', 'Delivery policy'], ['allergens', 'Allergen information'],
      ['accessibility', 'Accessibility statement'], ['hygiene', 'Food hygiene and safety'], ['contact_details', 'Contact and business details']]
      .map(([key, label]) => textarea(key, label)),
  ] },
]

export const starterContent = {
  homepage: { hero_title: 'Blueprint Kitchen', hero_subtitle: 'Burgers, wraps and sides for collection or delivery.', primary_cta_text: 'Order now', primary_cta_target: '/menu/', featured_title: 'House favourites', show_reviews: true, show_open_status: true },
  menu_page: { title: 'Our menu', subtitle: 'Pick a favourite and make it yours.', show_search: true },
  business_info: { business_name: 'Blueprint Kitchen', country: 'United Kingdom', email: 'hello@example.com' },
  opening_times: { days: Object.fromEntries(weekdays.map(day => [day, { closed: day === 'Monday', open: '17:00', close: '22:00' }])) },
  delivery_collection: { collection_intro: 'Order ahead and collect at the counter.' },
  contact_map: { title: 'Find us' },
  branding: { accent: '#b73022', links: [{ id: 'menu-link', text: 'Menu', href: '/menu/' }, { id: 'contact-link', text: 'Contact', href: '/contact/' }] },
  footer: { text: 'Blueprint Kitchen', show_contact: true, show_opening_times: true, show_legal_links: true },
}

const burgerOptions = [{
  id: 'meal-choice', name: 'Make it a meal', minimum: 0, maximum: 1,
  choices: [{ id: 'meal-upgrade', name: 'Add fries and a drink', price: '3.50' }],
}]

export const starterMenu = [
  { id: 'burgers', name: 'Burgers', items: [
    { id: 'classic', name: 'Classic Burger', description: 'Beef patty, lettuce, pickles and house sauce.', price: '6.95', available: true, allergens: 'Wheat, egg, mustard', groups: burgerOptions },
    { id: 'double', name: 'Double Smash', description: 'Two smashed patties, cheese and pickles.', price: '9.50', available: true, allergens: 'Wheat, milk', groups: [] },
    { id: 'halloumi', name: 'Halloumi Burger', description: 'Grilled halloumi, slaw and chilli jam.', price: '7.95', available: false, allergens: 'Wheat, milk', groups: [] },
  ] },
  { id: 'wraps', name: 'Wraps', items: [
    { id: 'shish', name: 'Chicken Shish Wrap', description: 'Chargrilled chicken, salad and garlic sauce.', price: '8.50', available: true, allergens: 'Wheat, egg', groups: [] },
    { id: 'falafel', name: 'Falafel Wrap', description: 'Falafel, crunchy salad and tahini.', price: '7.50', available: true, allergens: 'Wheat, sesame', groups: [] },
  ] },
  { id: 'sides', name: 'Sides and Extras', items: [
    { id: 'fries', name: 'Seasoned Fries', description: 'Crisp fries with house seasoning.', price: '3.25', available: true, allergens: '', groups: [] },
  ] },
]

export function moveDish(menu, from, to, dish) {
  if (!menu.some(category => category.id === to)) return menu
  return menu.map(category => {
    if (category.id === from && from === to) {
      return { ...category, items: category.items.map(item => item.id === dish.id ? dish : item) }
    }
    if (category.id === from) return { ...category, items: category.items.filter(item => item.id !== dish.id) }
    if (category.id === to) return { ...category, items: [...category.items, dish] }
    return category
  })
}

const validPrice = value => /^\d{1,5}(\.\d{1,2})?$/.test(String(value))

export function dishError(dish) {
  if (!dish.name.trim()) return 'Enter a dish name.'
  if (!validPrice(dish.price)) return 'Enter a price with up to two decimal places.'
  for (const group of dish.groups) {
    if (!group.name.trim() || !group.choices.length) return 'Name each option group and add at least one choice.'
    const minimum = Number(group.minimum)
    const maximum = Number(group.maximum)
    if (String(group.minimum).trim() === '' || String(group.maximum).trim() === '' ||
        !Number.isInteger(minimum) || !Number.isInteger(maximum) ||
        minimum < 0 || maximum < 1 || minimum > maximum || maximum > group.choices.length) {
      return 'Option limits must fit the number of choices, with the minimum no higher than the maximum.'
    }
    if (group.choices.some(choice => !choice.name.trim() || !validPrice(choice.price))) {
      return 'Name every choice and enter a valid extra charge (0 for no charge).'
    }
  }
  return ''
}

export const businessReady = business => ['business_name', 'phone', 'email', 'address_1', 'postcode']
  .every(key => Boolean(business[key]?.trim())) && /^\S+@\S+\.\S+$/.test(business.email)

export function launchReadiness(content, menu, setup) {
  const business = businessReady(content.business_info ?? {})
  const ordering = setup.orderingSaved && (setup.collection || setup.delivery)
  const dishes = menu.some(category => category.items.some(item => item.available && !dishError(item)))
  return { business, ordering: Boolean(ordering), dishes, ready: Boolean(business && ordering && dishes) }
}
