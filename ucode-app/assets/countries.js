// Country data for phone validation. min/max = national number digit length.
window.COUNTRIES = [
  { code: 'US', name: 'United States', dial: '+1',   flag: '\uD83C\uDDFA\uD83C\uDDF8', min: 10, max: 10 },
  { code: 'CA', name: 'Canada',        dial: '+1',   flag: '\uD83C\uDDE8\uD83C\uDDE6', min: 10, max: 10 },
  { code: 'GB', name: 'United Kingdom',dial: '+44',  flag: '\uD83C\uDDEC\uD83C\uDDE7', min: 10, max: 10 },
  { code: 'IN', name: 'India',         dial: '+91',  flag: '\uD83C\uDDEE\uD83C\uDDF3', min: 10, max: 10 },
  { code: 'AU', name: 'Australia',     dial: '+61',  flag: '\uD83C\uDDE6\uD83C\uDDFA', min: 9,  max: 9  },
  { code: 'DE', name: 'Germany',       dial: '+49',  flag: '\uD83C\uDDE9\uD83C\uDDEA', min: 10, max: 11 },
  { code: 'FR', name: 'France',        dial: '+33',  flag: '\uD83C\uDDEB\uD83C\uDDF7', min: 9,  max: 9  },
  { code: 'ES', name: 'Spain',         dial: '+34',  flag: '\uD83C\uDDEA\uD83C\uDDF8', min: 9,  max: 9  },
  { code: 'CN', name: 'China',         dial: '+86',  flag: '\uD83C\uDDE8\uD83C\uDDF3', min: 11, max: 11 },
  { code: 'JP', name: 'Japan',         dial: '+81',  flag: '\uD83C\uDDEF\uD83C\uDDF5', min: 10, max: 10 },
  { code: 'BR', name: 'Brazil',        dial: '+55',  flag: '\uD83C\uDDE7\uD83C\uDDF7', min: 10, max: 11 },
  { code: 'MX', name: 'Mexico',        dial: '+52',  flag: '\uD83C\uDDF2\uD83C\uDDFD', min: 10, max: 10 },
  { code: 'AE', name: 'UAE',           dial: '+971', flag: '\uD83C\uDDE6\uD83C\uDDEA', min: 9,  max: 9  },
  { code: 'SG', name: 'Singapore',     dial: '+65',  flag: '\uD83C\uDDF8\uD83C\uDDEC', min: 8,  max: 8  },
  { code: 'ZA', name: 'South Africa',  dial: '+27',  flag: '\uD83C\uDDFF\uD83C\uDDE6', min: 9,  max: 9  }
];
