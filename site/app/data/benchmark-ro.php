<?php
/**
 * Date oficiale pentru Business Benchmark — generat de tools/benchmark-data.php, nu se editează manual.
 * Sursa: Eurostat, Structural business statistics (sbs_sc_ovw); curs mediu anual EUR/RON (ert_bil_eur_a), actualizat de Eurostat la 2026-09-30, descărcat la 2026-12-08.
 * Valori: ent = întreprinderi, emp = persoane ocupate, turn_emp = cifra de afaceri netă pe persoană (mii EUR),
 * gor = rata brută a excedentului din exploatare (%), lc_emp = costul muncii pe persoană (mii EUR), labpry = valoarea adăugată pe persoană (mii EUR).
 */
defined('RADIANT') || exit;

return array (
  'geo' => 'RO',
  'year' => 2024,
  'eur_ron' => 4.9746,
  'source' => 
  array (
    'name' => 'Eurostat, Structural business statistics (sbs_sc_ovw); curs mediu anual EUR/RON (ert_bil_eur_a)',
    'url' => 'https://ec.europa.eu/eurostat/databrowser/view/sbs_sc_ovw/default/table',
    'updated' => '2026-09-30',
    'retrieved' => '2026-12-08',
    'license' => 'CC BY 4.0',
  ),
  'sectors' => 
  array (
    'B' => 'Mining and quarrying',
    'B05' => 'Mining of coal and lignite',
    'B06' => 'Extraction of crude petroleum and natural gas',
    'B07' => 'Mining of metal ores',
    'B08' => 'Other mining and quarrying',
    'B09' => 'Mining support service activities',
    'C' => 'Manufacturing',
    'C10' => 'Manufacture of food products',
    'C11' => 'Manufacture of beverages',
    'C12' => 'Manufacture of tobacco products',
    'C13' => 'Manufacture of textiles',
    'C14' => 'Manufacture of wearing apparel',
    'C15' => 'Manufacture of leather and related products',
    'C16' => 'Manufacture of wood and of products of wood and cork, except furniture; manufacture of articles of straw and plaiting materials',
    'C17' => 'Manufacture of paper and paper products',
    'C18' => 'Printing and reproduction of recorded media',
    'C19' => 'Manufacture of coke and refined petroleum products',
    'C20' => 'Manufacture of chemicals and chemical products',
    'C21' => 'Manufacture of basic pharmaceutical products and pharmaceutical preparations',
    'C22' => 'Manufacture of rubber and plastic products',
    'C23' => 'Manufacture of other non-metallic mineral products',
    'C24' => 'Manufacture of basic metals',
    'C25' => 'Manufacture of fabricated metal products, except machinery and equipment',
    'C26' => 'Manufacture of computer, electronic and optical products',
    'C27' => 'Manufacture of electrical equipment',
    'C28' => 'Manufacture of machinery and equipment n.e.c.',
    'C29' => 'Manufacture of motor vehicles, trailers and semi-trailers',
    'C30' => 'Manufacture of other transport equipment',
    'C31' => 'Manufacture of furniture',
    'C32' => 'Other manufacturing',
    'C33' => 'Repair and installation of machinery and equipment',
    'D' => 'Electricity, gas, steam and air conditioning supply',
    'D35' => 'Electricity, gas, steam and air conditioning supply',
    'E' => 'Water supply; sewerage, waste management and remediation activities',
    'E36' => 'Water collection, treatment and supply',
    'E37' => 'Sewerage',
    'E38' => 'Waste collection, treatment and disposal activities; materials recovery',
    'E39' => 'Remediation activities and other waste management services',
    'F' => 'Construction',
    'F41' => 'Construction of buildings',
    'F42' => 'Civil engineering',
    'F43' => 'Specialised construction activities',
    'G' => 'Wholesale and retail trade; repair of motor vehicles and motorcycles',
    'G45' => 'Wholesale and retail trade and repair of motor vehicles and motorcycles',
    'G46' => 'Wholesale trade, except of motor vehicles and motorcycles',
    'G47' => 'Retail trade, except of motor vehicles and motorcycles',
    'H' => 'Transportation and storage',
    'H49' => 'Land transport and transport via pipelines',
    'H50' => 'Water transport',
    'H51' => 'Air transport',
    'H52' => 'Warehousing and support activities for transportation',
    'H53' => 'Postal and courier activities',
    'I' => 'Accommodation and food service activities',
    'I55' => 'Accommodation',
    'I56' => 'Food and beverage service activities',
    'J' => 'Information and communication',
    'J58' => 'Publishing activities',
    'J59' => 'Motion picture, video and television programme production, sound recording and music publishing activities',
    'J60' => 'Programming and broadcasting activities',
    'J61' => 'Telecommunications',
    'J62' => 'Computer programming, consultancy and related activities',
    'J63' => 'Information service activities',
    'K' => 'Financial and insurance activities',
    'K64' => 'Financial service activities, except insurance and pension funding',
    'K65' => 'Insurance, reinsurance and pension funding, except compulsory social security',
    'K66' => 'Activities auxiliary to financial services and insurance activities',
    'L' => 'Real estate activities',
    'L68' => 'Real estate activities',
    'M' => 'Professional, scientific and technical activities',
    'M69' => 'Legal and accounting activities',
    'M70' => 'Activities of head offices; management consultancy activities',
    'M71' => 'Architectural and engineering activities; technical testing and analysis',
    'M72' => 'Scientific research and development',
    'M73' => 'Advertising and market research',
    'M74' => 'Other professional, scientific and technical activities',
    'M75' => 'Veterinary activities',
    'N' => 'Administrative and support service activities',
    'N77' => 'Rental and leasing activities',
    'N78' => 'Employment activities',
    'N79' => 'Travel agency, tour operator and other reservation service and related activities',
    'N80' => 'Security and investigation activities',
    'N81' => 'Services to buildings and landscape activities',
    'N82' => 'Office administrative, office support and other business support activities',
    'P' => 'Education',
    'P85' => 'Education',
    'Q' => 'Human health and social work activities',
    'Q86' => 'Human health activities',
    'Q87' => 'Residential care activities',
    'Q88' => 'Social work activities without accommodation',
    'R' => 'Arts, entertainment and recreation',
    'R90' => 'Creative, arts and entertainment activities',
    'R91' => 'Libraries, archives, museums and other cultural activities',
    'R92' => 'Gambling and betting activities',
    'R93' => 'Sports activities and amusement and recreation activities',
    'S95' => 'Repair of computers and personal and household goods',
    'S96' => 'Other personal service activities',
  ),
  'values' => 
  array (
    'B' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 1308.0,
        'emp' => 26154.0,
        'turn_emp' => 163.56,
        'gor' => 32.91,
        'lc_emp' => 25.89,
        'labpry' => 80.88,
      ),
      '0-9' => 
      array (
        'ent' => 961.0,
        'emp' => 2343.0,
        'turn_emp' => 291.22,
        'gor' => 23.78,
        'lc_emp' => 14.37,
        'labpry' => 83.98,
      ),
      '10-19' => 
      array (
        'ent' => 132.0,
        'emp' => 1847.0,
        'turn_emp' => 87.48,
        'gor' => 9.97,
        'lc_emp' => 20.13,
        'labpry' => 29.43,
      ),
      '20-49' => 
      array (
        'ent' => 144.0,
        'emp' => 4533.0,
        'turn_emp' => 107.17,
        'gor' => 20.33,
        'lc_emp' => 16.75,
        'labpry' => 39.01,
      ),
      '50-249' => 
      array (
        'ent' => 61.0,
        'emp' => 6472.0,
        'turn_emp' => 142.58,
        'gor' => 29.51,
        'lc_emp' => 22.06,
        'labpry' => 65.01,
      ),
      'GE250' => 
      array (
        'ent' => 10.0,
        'emp' => 10959.0,
        'turn_emp' => 184.8,
        'gor' => 42.39,
        'lc_emp' => 35.36,
        'labpry' => 115.57,
      ),
    ),
    'B05' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 15.0,
        'emp' => 147.0,
        'turn_emp' => 151.61,
        'gor' => 16.26,
        'lc_emp' => 11.44,
        'labpry' => 36.38,
      ),
      '0-9' => 
      array (
        'ent' => 11.0,
        'emp' => 22.0,
        'turn_emp' => 524.9,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '10-19' => 
      array (
        'ent' => 1.0,
        'emp' => 17.0,
        'turn_emp' => 141.33,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '20-49' => 
      array (
        'ent' => 2.0,
        'emp' => 51.0,
        'turn_emp' => 117.24,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '50-249' => 
      array (
        'ent' => 1.0,
        'emp' => 57.0,
        'turn_emp' => 41.36,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 0.0,
        'emp' => 0.0,
        'turn_emp' => NULL,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'B06' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 24.0,
        'emp' => 6311.0,
        'turn_emp' => 314.78,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '0-9' => 
      array (
        'ent' => 11.0,
        'emp' => 26.0,
        'turn_emp' => 4492.17,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '10-19' => 
      array (
        'ent' => 4.0,
        'emp' => 62.0,
        'turn_emp' => 23.09,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '20-49' => 
      array (
        'ent' => 2.0,
        'emp' => 68.0,
        'turn_emp' => 302.88,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '50-249' => 
      array (
        'ent' => 6.0,
        'emp' => 864.0,
        'turn_emp' => 386.18,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 1.0,
        'emp' => 5291.0,
        'turn_emp' => 286.16,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'B07' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 43.0,
        'emp' => 1360.0,
        'turn_emp' => 72.56,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '0-9' => 
      array (
        'ent' => 32.0,
        'emp' => 70.0,
        'turn_emp' => 63.54,
        'gor' => -2.41,
        'lc_emp' => 9.34,
        'labpry' => 8.42,
      ),
      '10-19' => 
      array (
        'ent' => 2.0,
        'emp' => 25.0,
        'turn_emp' => 23.96,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '20-49' => 
      array (
        'ent' => 3.0,
        'emp' => 68.0,
        'turn_emp' => 1.4,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '50-249' => 
      array (
        'ent' => 5.0,
        'emp' => 612.0,
        'turn_emp' => 19.96,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 1.0,
        'emp' => 585.0,
        'turn_emp' => 139.02,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'B08' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 1052.0,
        'emp' => 12953.0,
        'turn_emp' => 92.6,
        'gor' => 24.4,
        'lc_emp' => 16.56,
        'labpry' => 39.85,
      ),
      '0-9' => 
      array (
        'ent' => 771.0,
        'emp' => 2024.0,
        'turn_emp' => 73.93,
        'gor' => 54.54,
        'lc_emp' => 13.79,
        'labpry' => 54.43,
      ),
      '10-19' => 
      array (
        'ent' => 119.0,
        'emp' => 1657.0,
        'turn_emp' => 85.64,
        'gor' => 18.54,
        'lc_emp' => 19.12,
        'labpry' => 35.55,
      ),
      '20-49' => 
      array (
        'ent' => 121.0,
        'emp' => 3867.0,
        'turn_emp' => 106.82,
        'gor' => 20.87,
        'lc_emp' => 14.42,
        'labpry' => 37.11,
      ),
      '50-249' => 
      array (
        'ent' => 39.0,
        'emp' => 3727.0,
        'turn_emp' => 100.72,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 2.0,
        'emp' => 1678.0,
        'turn_emp' => 71.18,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'B09' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 174.0,
        'emp' => 5383.0,
        'turn_emp' => 180.32,
        'gor' => 7.68,
        'lc_emp' => 35.96,
        'labpry' => 51.25,
      ),
      '0-9' => 
      array (
        'ent' => 136.0,
        'emp' => 201.0,
        'turn_emp' => 1989.56,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '10-19' => 
      array (
        'ent' => 6.0,
        'emp' => 86.0,
        'turn_emp' => 177.22,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '20-49' => 
      array (
        'ent' => 16.0,
        'emp' => 479.0,
        'turn_emp' => 96.14,
        'gor' => 10.94,
        'lc_emp' => 30.97,
        'labpry' => 42.47,
      ),
      '50-249' => 
      array (
        'ent' => 10.0,
        'emp' => 1212.0,
        'turn_emp' => 164.31,
        'gor' => 7.74,
        'lc_emp' => 30.42,
        'labpry' => 44.58,
      ),
      'GE250' => 
      array (
        'ent' => 6.0,
        'emp' => 3405.0,
        'turn_emp' => 91.14,
        'gor' => 12.0,
        'lc_emp' => 40.17,
        'labpry' => 52.69,
      ),
    ),
    'C' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 76284.0,
        'emp' => 1072454.0,
        'turn_emp' => 125.67,
        'gor' => 9.07,
        'lc_emp' => 18.04,
        'labpry' => 30.08,
      ),
      '0-9' => 
      array (
        'ent' => 65601.0,
        'emp' => 126801.0,
        'turn_emp' => 43.5,
        'gor' => 10.49,
        'lc_emp' => 7.97,
        'labpry' => 12.75,
      ),
      '10-19' => 
      array (
        'ent' => 4328.0,
        'emp' => 59007.0,
        'turn_emp' => 63.36,
        'gor' => 10.56,
        'lc_emp' => 12.82,
        'labpry' => 19.88,
      ),
      '20-49' => 
      array (
        'ent' => 3502.0,
        'emp' => 108416.0,
        'turn_emp' => 72.4,
        'gor' => 8.44,
        'lc_emp' => 13.63,
        'labpry' => 20.15,
      ),
      '50-249' => 
      array (
        'ent' => 2249.0,
        'emp' => 241992.0,
        'turn_emp' => 91.8,
        'gor' => 8.64,
        'lc_emp' => 16.57,
        'labpry' => 25.07,
      ),
      'GE250' => 
      array (
        'ent' => 604.0,
        'emp' => 536238.0,
        'turn_emp' => 178.01,
        'gor' => 9.08,
        'lc_emp' => 22.56,
        'labpry' => 39.57,
      ),
    ),
    'C10' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 13414.0,
        'emp' => 174704.0,
        'turn_emp' => 97.51,
        'gor' => 4.66,
        'lc_emp' => 13.84,
        'labpry' => 18.83,
      ),
      '0-9' => 
      array (
        'ent' => 11005.0,
        'emp' => 25533.0,
        'turn_emp' => 42.76,
        'gor' => -0.92,
        'lc_emp' => 9.68,
        'labpry' => 9.58,
      ),
      '10-19' => 
      array (
        'ent' => 1098.0,
        'emp' => 14938.0,
        'turn_emp' => 45.19,
        'gor' => -1.07,
        'lc_emp' => 8.46,
        'labpry' => 8.22,
      ),
      '20-49' => 
      array (
        'ent' => 793.0,
        'emp' => 24449.0,
        'turn_emp' => 67.62,
        'gor' => 2.69,
        'lc_emp' => 11.0,
        'labpry' => 13.15,
      ),
      '50-249' => 
      array (
        'ent' => 416.0,
        'emp' => 44592.0,
        'turn_emp' => 98.22,
        'gor' => 2.66,
        'lc_emp' => 14.18,
        'labpry' => 17.23,
      ),
      'GE250' => 
      array (
        'ent' => 102.0,
        'emp' => 65192.0,
        'turn_emp' => 141.67,
        'gor' => 7.04,
        'lc_emp' => 17.54,
        'labpry' => 28.12,
      ),
    ),
    'C11' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 1697.0,
        'emp' => 22309.0,
        'turn_emp' => 200.63,
        'gor' => 20.19,
        'lc_emp' => 24.16,
        'labpry' => 65.48,
      ),
      '0-9' => 
      array (
        'ent' => 1558.0,
        'emp' => 2280.0,
        'turn_emp' => 19.29,
        'gor' => -0.03,
        'lc_emp' => 4.25,
        'labpry' => 4.35,
      ),
      '10-19' => 
      array (
        'ent' => 49.0,
        'emp' => 720.0,
        'turn_emp' => 61.13,
        'gor' => 4.58,
        'lc_emp' => 10.92,
        'labpry' => 14.01,
      ),
      '20-49' => 
      array (
        'ent' => 38.0,
        'emp' => 1086.0,
        'turn_emp' => 97.38,
        'gor' => 17.2,
        'lc_emp' => 15.58,
        'labpry' => 32.79,
      ),
      '50-249' => 
      array (
        'ent' => 37.0,
        'emp' => 4285.0,
        'turn_emp' => 156.65,
        'gor' => 15.99,
        'lc_emp' => 20.27,
        'labpry' => 45.98,
      ),
      'GE250' => 
      array (
        'ent' => 15.0,
        'emp' => 13938.0,
        'turn_emp' => 259.06,
        'gor' => 21.5,
        'lc_emp' => 29.97,
        'labpry' => 86.68,
      ),
    ),
    'C12' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 6.0,
        'emp' => 2246.0,
        'turn_emp' => 400.76,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '0-9' => 
      array (
        'ent' => 2.0,
        'emp' => 5.0,
        'turn_emp' => 22.07,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '10-19' => 
      array (
        'ent' => 0.0,
        'emp' => 0.0,
        'turn_emp' => NULL,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '20-49' => 
      array (
        'ent' => 1.0,
        'emp' => 23.0,
        'turn_emp' => 43.16,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '50-249' => 
      array (
        'ent' => 1.0,
        'emp' => 137.0,
        'turn_emp' => 92.23,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 2.0,
        'emp' => 2081.0,
        'turn_emp' => 425.93,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'C13' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 2136.0,
        'emp' => 23655.0,
        'turn_emp' => 73.35,
        'gor' => 7.0,
        'lc_emp' => 13.52,
        'labpry' => 19.12,
      ),
      '0-9' => 
      array (
        'ent' => 1873.0,
        'emp' => 3430.0,
        'turn_emp' => 30.41,
        'gor' => 11.45,
        'lc_emp' => 7.44,
        'labpry' => 11.17,
      ),
      '10-19' => 
      array (
        'ent' => 99.0,
        'emp' => 1403.0,
        'turn_emp' => 63.84,
        'gor' => 17.07,
        'lc_emp' => 16.9,
        'labpry' => 28.34,
      ),
      '20-49' => 
      array (
        'ent' => 89.0,
        'emp' => 2758.0,
        'turn_emp' => 53.09,
        'gor' => 10.08,
        'lc_emp' => 12.0,
        'labpry' => 17.72,
      ),
      '50-249' => 
      array (
        'ent' => 58.0,
        'emp' => 7148.0,
        'turn_emp' => 57.28,
        'gor' => 9.91,
        'lc_emp' => 14.68,
        'labpry' => 20.89,
      ),
      'GE250' => 
      array (
        'ent' => 17.0,
        'emp' => 8916.0,
        'turn_emp' => 110.51,
        'gor' => 3.94,
        'lc_emp' => 14.88,
        'labpry' => 19.74,
      ),
    ),
    'C14' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 6461.0,
        'emp' => 67681.0,
        'turn_emp' => 26.97,
        'gor' => 7.21,
        'lc_emp' => 10.89,
        'labpry' => 13.16,
      ),
      '0-9' => 
      array (
        'ent' => 5528.0,
        'emp' => 9472.0,
        'turn_emp' => 19.98,
        'gor' => 18.31,
        'lc_emp' => 4.21,
        'labpry' => 7.97,
      ),
      '10-19' => 
      array (
        'ent' => 345.0,
        'emp' => 4791.0,
        'turn_emp' => 40.19,
        'gor' => 16.96,
        'lc_emp' => 13.9,
        'labpry' => 21.1,
      ),
      '20-49' => 
      array (
        'ent' => 322.0,
        'emp' => 10089.0,
        'turn_emp' => 20.18,
        'gor' => 3.26,
        'lc_emp' => 10.31,
        'labpry' => 11.27,
      ),
      '50-249' => 
      array (
        'ent' => 230.0,
        'emp' => 24251.0,
        'turn_emp' => 22.69,
        'gor' => 2.63,
        'lc_emp' => 11.41,
        'labpry' => 12.37,
      ),
      'GE250' => 
      array (
        'ent' => 36.0,
        'emp' => 19078.0,
        'turn_emp' => 36.14,
        'gor' => 6.27,
        'lc_emp' => 13.09,
        'labpry' => 15.75,
      ),
    ),
    'C15' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 1351.0,
        'emp' => 23679.0,
        'turn_emp' => 36.47,
        'gor' => 4.06,
        'lc_emp' => 12.76,
        'labpry' => 14.65,
      ),
      '0-9' => 
      array (
        'ent' => 1061.0,
        'emp' => 1990.0,
        'turn_emp' => 23.76,
        'gor' => 8.95,
        'lc_emp' => 5.72,
        'labpry' => 7.98,
      ),
      '10-19' => 
      array (
        'ent' => 92.0,
        'emp' => 1260.0,
        'turn_emp' => 27.51,
        'gor' => -3.29,
        'lc_emp' => 11.57,
        'labpry' => 10.99,
      ),
      '20-49' => 
      array (
        'ent' => 96.0,
        'emp' => 3015.0,
        'turn_emp' => 31.33,
        'gor' => 2.65,
        'lc_emp' => 11.85,
        'labpry' => 13.02,
      ),
      '50-249' => 
      array (
        'ent' => 84.0,
        'emp' => 8524.0,
        'turn_emp' => 26.44,
        'gor' => -0.28,
        'lc_emp' => 12.3,
        'labpry' => 12.58,
      ),
      'GE250' => 
      array (
        'ent' => 18.0,
        'emp' => 8890.0,
        'turn_emp' => 51.94,
        'gor' => 6.51,
        'lc_emp' => 15.27,
        'labpry' => 19.21,
      ),
    ),
    'C16' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 7227.0,
        'emp' => 42369.0,
        'turn_emp' => 88.4,
        'gor' => 7.44,
        'lc_emp' => 11.74,
        'labpry' => 18.67,
      ),
      '0-9' => 
      array (
        'ent' => 6484.0,
        'emp' => 12607.0,
        'turn_emp' => 37.78,
        'gor' => 11.87,
        'lc_emp' => 4.6,
        'labpry' => 9.2,
      ),
      '10-19' => 
      array (
        'ent' => 397.0,
        'emp' => 5342.0,
        'turn_emp' => 71.33,
        'gor' => 13.68,
        'lc_emp' => 11.78,
        'labpry' => 21.85,
      ),
      '20-49' => 
      array (
        'ent' => 243.0,
        'emp' => 7425.0,
        'turn_emp' => 61.71,
        'gor' => 10.04,
        'lc_emp' => 11.08,
        'labpry' => 17.59,
      ),
      '50-249' => 
      array (
        'ent' => 92.0,
        'emp' => 9075.0,
        'turn_emp' => 73.59,
        'gor' => 5.92,
        'lc_emp' => 13.73,
        'labpry' => 18.5,
      ),
      'GE250' => 
      array (
        'ent' => 11.0,
        'emp' => 7920.0,
        'turn_emp' => 222.51,
        'gor' => 4.8,
        'lc_emp' => 21.42,
        'labpry' => 32.8,
      ),
    ),
    'C17' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 908.0,
        'emp' => 14489.0,
        'turn_emp' => 132.9,
        'gor' => 8.81,
        'lc_emp' => 17.78,
        'labpry' => 30.05,
      ),
      '0-9' => 
      array (
        'ent' => 707.0,
        'emp' => 1601.0,
        'turn_emp' => 65.93,
        'gor' => 17.46,
        'lc_emp' => 8.1,
        'labpry' => 19.84,
      ),
      '10-19' => 
      array (
        'ent' => 75.0,
        'emp' => 1030.0,
        'turn_emp' => 81.0,
        'gor' => 13.29,
        'lc_emp' => 12.9,
        'labpry' => 24.04,
      ),
      '20-49' => 
      array (
        'ent' => 84.0,
        'emp' => 2695.0,
        'turn_emp' => 99.27,
        'gor' => 10.15,
        'lc_emp' => 14.43,
        'labpry' => 24.95,
      ),
      '50-249' => 
      array (
        'ent' => 32.0,
        'emp' => 3949.0,
        'turn_emp' => 142.46,
        'gor' => 9.09,
        'lc_emp' => 18.21,
        'labpry' => 31.8,
      ),
      'GE250' => 
      array (
        'ent' => 10.0,
        'emp' => 5214.0,
        'turn_emp' => 173.85,
        'gor' => 6.83,
        'lc_emp' => 23.12,
        'labpry' => 35.67,
      ),
    ),
    'C18' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 2876.0,
        'emp' => 14062.0,
        'turn_emp' => 74.03,
        'gor' => 19.27,
        'lc_emp' => 14.64,
        'labpry' => 29.41,
      ),
      '0-9' => 
      array (
        'ent' => 2660.0,
        'emp' => 4699.0,
        'turn_emp' => 40.64,
        'gor' => 12.49,
        'lc_emp' => 8.59,
        'labpry' => 13.86,
      ),
      '10-19' => 
      array (
        'ent' => 97.0,
        'emp' => 1261.0,
        'turn_emp' => 61.65,
        'gor' => 17.27,
        'lc_emp' => 15.54,
        'labpry' => 26.68,
      ),
      '20-49' => 
      array (
        'ent' => 73.0,
        'emp' => 2202.0,
        'turn_emp' => 59.46,
        'gor' => 18.99,
        'lc_emp' => 13.6,
        'labpry' => 25.28,
      ),
      '50-249' => 
      array (
        'ent' => 42.0,
        'emp' => 4230.0,
        'turn_emp' => 108.54,
        'gor' => 15.2,
        'lc_emp' => 19.87,
        'labpry' => 37.03,
      ),
      'GE250' => 
      array (
        'ent' => 4.0,
        'emp' => 1670.0,
        'turn_emp' => 109.12,
        'gor' => 37.68,
        'lc_emp' => 19.08,
        'labpry' => 61.33,
      ),
    ),
    'C19' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 35.0,
        'emp' => 13634.0,
        'turn_emp' => 951.06,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '0-9' => 
      array (
        'ent' => 22.0,
        'emp' => 52.0,
        'turn_emp' => 160.31,
        'gor' => 24.37,
        'lc_emp' => 9.02,
        'labpry' => 48.33,
      ),
      '10-19' => 
      array (
        'ent' => 8.0,
        'emp' => 105.0,
        'turn_emp' => 168.73,
        'gor' => -1.01,
        'lc_emp' => 15.12,
        'labpry' => 13.92,
      ),
      '20-49' => 
      array (
        'ent' => 0.0,
        'emp' => 0.0,
        'turn_emp' => NULL,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '50-249' => 
      array (
        'ent' => 3.0,
        'emp' => 296.0,
        'turn_emp' => 630.14,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 2.0,
        'emp' => 13181.0,
        'turn_emp' => 967.62,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'C20' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 945.0,
        'emp' => 18817.0,
        'turn_emp' => 207.06,
        'gor' => 8.55,
        'lc_emp' => 22.11,
        'labpry' => 40.59,
      ),
      '0-9' => 
      array (
        'ent' => 748.0,
        'emp' => 1596.0,
        'turn_emp' => 120.92,
        'gor' => 15.06,
        'lc_emp' => 10.26,
        'labpry' => 28.75,
      ),
      '10-19' => 
      array (
        'ent' => 65.0,
        'emp' => 905.0,
        'turn_emp' => 89.12,
        'gor' => 12.66,
        'lc_emp' => 13.2,
        'labpry' => 24.92,
      ),
      '20-49' => 
      array (
        'ent' => 72.0,
        'emp' => 2266.0,
        'turn_emp' => 231.12,
        'gor' => -3.51,
        'lc_emp' => 18.69,
        'labpry' => 11.18,
      ),
      '50-249' => 
      array (
        'ent' => 44.0,
        'emp' => 4804.0,
        'turn_emp' => 159.84,
        'gor' => 15.76,
        'lc_emp' => 22.29,
        'labpry' => 48.19,
      ),
      'GE250' => 
      array (
        'ent' => 16.0,
        'emp' => 9246.0,
        'turn_emp' => 252.1,
        'gor' => 8.2,
        'lc_emp' => 25.77,
        'labpry' => 47.42,
      ),
    ),
    'C21' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 114.0,
        'emp' => 11628.0,
        'turn_emp' => 155.92,
        'gor' => 16.2,
        'lc_emp' => 27.26,
        'labpry' => 53.42,
      ),
      '0-9' => 
      array (
        'ent' => 54.0,
        'emp' => 145.0,
        'turn_emp' => 134.61,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '10-19' => 
      array (
        'ent' => 11.0,
        'emp' => 154.0,
        'turn_emp' => 143.35,
        'gor' => 31.16,
        'lc_emp' => 18.0,
        'labpry' => 63.25,
      ),
      '20-49' => 
      array (
        'ent' => 16.0,
        'emp' => 566.0,
        'turn_emp' => 62.58,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '50-249' => 
      array (
        'ent' => 19.0,
        'emp' => 2128.0,
        'turn_emp' => 84.63,
        'gor' => 22.05,
        'lc_emp' => 20.16,
        'labpry' => 39.39,
      ),
      'GE250' => 
      array (
        'ent' => 14.0,
        'emp' => 8635.0,
        'turn_emp' => 180.18,
        'gor' => 20.47,
        'lc_emp' => 29.93,
        'labpry' => 67.84,
      ),
    ),
    'C22' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 3237.0,
        'emp' => 70269.0,
        'turn_emp' => 129.76,
        'gor' => 10.22,
        'lc_emp' => 18.88,
        'labpry' => 32.75,
      ),
      '0-9' => 
      array (
        'ent' => 2516.0,
        'emp' => 5506.0,
        'turn_emp' => 65.26,
        'gor' => 10.55,
        'lc_emp' => 10.75,
        'labpry' => 17.92,
      ),
      '10-19' => 
      array (
        'ent' => 260.0,
        'emp' => 3593.0,
        'turn_emp' => 77.33,
        'gor' => 11.21,
        'lc_emp' => 12.6,
        'labpry' => 21.63,
      ),
      '20-49' => 
      array (
        'ent' => 228.0,
        'emp' => 7262.0,
        'turn_emp' => 103.14,
        'gor' => 10.05,
        'lc_emp' => 15.08,
        'labpry' => 25.9,
      ),
      '50-249' => 
      array (
        'ent' => 196.0,
        'emp' => 22232.0,
        'turn_emp' => 118.0,
        'gor' => 10.59,
        'lc_emp' => 18.09,
        'labpry' => 31.19,
      ),
      'GE250' => 
      array (
        'ent' => 37.0,
        'emp' => 31676.0,
        'turn_emp' => 161.28,
        'gor' => 9.97,
        'lc_emp' => 22.44,
        'labpry' => 39.25,
      ),
    ),
    'C23' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 4368.0,
        'emp' => 41579.0,
        'turn_emp' => 134.82,
        'gor' => 15.81,
        'lc_emp' => 18.94,
        'labpry' => 40.98,
      ),
      '0-9' => 
      array (
        'ent' => 3857.0,
        'emp' => 7038.0,
        'turn_emp' => 38.02,
        'gor' => 18.04,
        'lc_emp' => 8.78,
        'labpry' => 15.88,
      ),
      '10-19' => 
      array (
        'ent' => 223.0,
        'emp' => 3059.0,
        'turn_emp' => 74.25,
        'gor' => 10.99,
        'lc_emp' => 11.49,
        'labpry' => 19.98,
      ),
      '20-49' => 
      array (
        'ent' => 170.0,
        'emp' => 5356.0,
        'turn_emp' => 102.35,
        'gor' => 8.56,
        'lc_emp' => 15.41,
        'labpry' => 24.64,
      ),
      '50-249' => 
      array (
        'ent' => 87.0,
        'emp' => 9068.0,
        'turn_emp' => 127.86,
        'gor' => 12.45,
        'lc_emp' => 19.79,
        'labpry' => 36.47,
      ),
      'GE250' => 
      array (
        'ent' => 31.0,
        'emp' => 17058.0,
        'turn_emp' => 199.51,
        'gor' => 18.27,
        'lc_emp' => 25.12,
        'labpry' => 62.64,
      ),
    ),
    'C24' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 353.0,
        'emp' => 25357.0,
        'turn_emp' => 184.86,
        'gor' => 1.37,
        'lc_emp' => 23.6,
        'labpry' => 27.54,
      ),
      '0-9' => 
      array (
        'ent' => 232.0,
        'emp' => 579.0,
        'turn_emp' => 218.77,
        'gor' => -13.18,
        'lc_emp' => 8.02,
        'labpry' => -20.57,
      ),
      '10-19' => 
      array (
        'ent' => 40.0,
        'emp' => 550.0,
        'turn_emp' => 201.96,
        'gor' => 6.63,
        'lc_emp' => 13.85,
        'labpry' => 27.62,
      ),
      '20-49' => 
      array (
        'ent' => 27.0,
        'emp' => 790.0,
        'turn_emp' => 158.96,
        'gor' => 4.52,
        'lc_emp' => 16.21,
        'labpry' => 23.91,
      ),
      '50-249' => 
      array (
        'ent' => 37.0,
        'emp' => 4150.0,
        'turn_emp' => 199.29,
        'gor' => 7.14,
        'lc_emp' => 21.88,
        'labpry' => 36.91,
      ),
      'GE250' => 
      array (
        'ent' => 17.0,
        'emp' => 19288.0,
        'turn_emp' => 181.31,
        'gor' => 0.25,
        'lc_emp' => 25.02,
        'labpry' => 27.11,
      ),
    ),
    'C25' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 10179.0,
        'emp' => 89298.0,
        'turn_emp' => 91.77,
        'gor' => 9.86,
        'lc_emp' => 16.33,
        'labpry' => 25.98,
      ),
      '0-9' => 
      array (
        'ent' => 8764.0,
        'emp' => 16860.0,
        'turn_emp' => 45.69,
        'gor' => 17.99,
        'lc_emp' => 7.96,
        'labpry' => 16.42,
      ),
      '10-19' => 
      array (
        'ent' => 592.0,
        'emp' => 8050.0,
        'turn_emp' => 70.01,
        'gor' => 11.47,
        'lc_emp' => 14.57,
        'labpry' => 23.03,
      ),
      '20-49' => 
      array (
        'ent' => 506.0,
        'emp' => 15666.0,
        'turn_emp' => 71.52,
        'gor' => 13.62,
        'lc_emp' => 16.14,
        'labpry' => 26.39,
      ),
      '50-249' => 
      array (
        'ent' => 282.0,
        'emp' => 28574.0,
        'turn_emp' => 102.07,
        'gor' => 8.55,
        'lc_emp' => 18.62,
        'labpry' => 28.0,
      ),
      'GE250' => 
      array (
        'ent' => 35.0,
        'emp' => 20148.0,
        'turn_emp' => 140.18,
        'gor' => 7.18,
        'lc_emp' => 20.92,
        'labpry' => 31.97,
      ),
    ),
    'C26' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 725.0,
        'emp' => 36567.0,
        'turn_emp' => 107.15,
        'gor' => 7.91,
        'lc_emp' => 24.71,
        'labpry' => 34.03,
      ),
      '0-9' => 
      array (
        'ent' => 567.0,
        'emp' => 1317.0,
        'turn_emp' => 61.75,
        'gor' => 18.17,
        'lc_emp' => 7.41,
        'labpry' => 18.85,
      ),
      '10-19' => 
      array (
        'ent' => 39.0,
        'emp' => 545.0,
        'turn_emp' => 166.22,
        'gor' => 17.44,
        'lc_emp' => 25.16,
        'labpry' => 54.87,
      ),
      '20-49' => 
      array (
        'ent' => 37.0,
        'emp' => 1051.0,
        'turn_emp' => 141.73,
        'gor' => 4.48,
        'lc_emp' => 21.61,
        'labpry' => 28.71,
      ),
      '50-249' => 
      array (
        'ent' => 51.0,
        'emp' => 6108.0,
        'turn_emp' => 100.93,
        'gor' => 13.12,
        'lc_emp' => 18.14,
        'labpry' => 31.94,
      ),
      'GE250' => 
      array (
        'ent' => 31.0,
        'emp' => 27546.0,
        'turn_emp' => 108.21,
        'gor' => 6.43,
        'lc_emp' => 27.1,
        'labpry' => 35.01,
      ),
    ),
    'C27' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 680.0,
        'emp' => 52774.0,
        'turn_emp' => 149.1,
        'gor' => 7.74,
        'lc_emp' => 18.3,
        'labpry' => 30.51,
      ),
      '0-9' => 
      array (
        'ent' => 409.0,
        'emp' => 884.0,
        'turn_emp' => 81.67,
        'gor' => 27.56,
        'lc_emp' => 9.11,
        'labpry' => 31.86,
      ),
      '10-19' => 
      array (
        'ent' => 66.0,
        'emp' => 927.0,
        'turn_emp' => 76.93,
        'gor' => 12.72,
        'lc_emp' => 14.3,
        'labpry' => 24.49,
      ),
      '20-49' => 
      array (
        'ent' => 79.0,
        'emp' => 2548.0,
        'turn_emp' => 83.58,
        'gor' => 16.1,
        'lc_emp' => 17.25,
        'labpry' => 31.23,
      ),
      '50-249' => 
      array (
        'ent' => 82.0,
        'emp' => 9104.0,
        'turn_emp' => 103.64,
        'gor' => 7.48,
        'lc_emp' => 17.05,
        'labpry' => 25.38,
      ),
      'GE250' => 
      array (
        'ent' => 44.0,
        'emp' => 39311.0,
        'turn_emp' => 167.09,
        'gor' => 7.24,
        'lc_emp' => 18.95,
        'labpry' => 31.76,
      ),
    ),
    'C28' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 1116.0,
        'emp' => 44426.0,
        'turn_emp' => 129.51,
        'gor' => 10.34,
        'lc_emp' => 22.4,
        'labpry' => 36.67,
      ),
      '0-9' => 
      array (
        'ent' => 779.0,
        'emp' => 1974.0,
        'turn_emp' => 125.62,
        'gor' => 7.48,
        'lc_emp' => 19.36,
        'labpry' => 29.28,
      ),
      '10-19' => 
      array (
        'ent' => 95.0,
        'emp' => 1300.0,
        'turn_emp' => 78.24,
        'gor' => 16.94,
        'lc_emp' => 17.56,
        'labpry' => 31.4,
      ),
      '20-49' => 
      array (
        'ent' => 105.0,
        'emp' => 3322.0,
        'turn_emp' => 82.96,
        'gor' => 11.22,
        'lc_emp' => 19.49,
        'labpry' => 29.38,
      ),
      '50-249' => 
      array (
        'ent' => 108.0,
        'emp' => 12230.0,
        'turn_emp' => 101.22,
        'gor' => 10.43,
        'lc_emp' => 20.67,
        'labpry' => 32.03,
      ),
      'GE250' => 
      array (
        'ent' => 29.0,
        'emp' => 25600.0,
        'turn_emp' => 151.96,
        'gor' => 10.26,
        'lc_emp' => 24.09,
        'labpry' => 40.67,
      ),
    ),
    'C29' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 520.0,
        'emp' => 156101.0,
        'turn_emp' => 187.45,
        'gor' => 6.59,
        'lc_emp' => 23.33,
        'labpry' => 36.46,
      ),
      '0-9' => 
      array (
        'ent' => 256.0,
        'emp' => 581.0,
        'turn_emp' => 39.66,
        'gor' => 24.1,
        'lc_emp' => 5.84,
        'labpry' => 15.6,
      ),
      '10-19' => 
      array (
        'ent' => 40.0,
        'emp' => 558.0,
        'turn_emp' => 84.65,
        'gor' => 13.23,
        'lc_emp' => 18.72,
        'labpry' => 30.49,
      ),
      '20-49' => 
      array (
        'ent' => 61.0,
        'emp' => 2071.0,
        'turn_emp' => 101.25,
        'gor' => 10.76,
        'lc_emp' => 16.05,
        'labpry' => 27.42,
      ),
      '50-249' => 
      array (
        'ent' => 92.0,
        'emp' => 10256.0,
        'turn_emp' => 118.08,
        'gor' => 12.05,
        'lc_emp' => 18.6,
        'labpry' => 33.57,
      ),
      'GE250' => 
      array (
        'ent' => 71.0,
        'emp' => 142635.0,
        'turn_emp' => 194.69,
        'gor' => 6.3,
        'lc_emp' => 23.87,
        'labpry' => 36.9,
      ),
    ),
    'C30' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 459.0,
        'emp' => 28322.0,
        'turn_emp' => 100.03,
        'gor' => 7.54,
        'lc_emp' => 21.87,
        'labpry' => 30.43,
      ),
      '0-9' => 
      array (
        'ent' => 311.0,
        'emp' => 649.0,
        'turn_emp' => 130.23,
        'gor' => 11.4,
        'lc_emp' => 15.32,
        'labpry' => 30.76,
      ),
      '10-19' => 
      array (
        'ent' => 41.0,
        'emp' => 541.0,
        'turn_emp' => 75.52,
        'gor' => 29.61,
        'lc_emp' => 28.63,
        'labpry' => 51.9,
      ),
      '20-49' => 
      array (
        'ent' => 47.0,
        'emp' => 1439.0,
        'turn_emp' => 47.43,
        'gor' => 13.97,
        'lc_emp' => 13.96,
        'labpry' => 21.06,
      ),
      '50-249' => 
      array (
        'ent' => 38.0,
        'emp' => 4294.0,
        'turn_emp' => 66.41,
        'gor' => 12.67,
        'lc_emp' => 19.14,
        'labpry' => 28.37,
      ),
      'GE250' => 
      array (
        'ent' => 22.0,
        'emp' => 21399.0,
        'turn_emp' => 110.01,
        'gor' => 6.21,
        'lc_emp' => 22.98,
        'labpry' => 30.92,
      ),
    ),
    'C31' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 6391.0,
        'emp' => 51014.0,
        'turn_emp' => 53.17,
        'gor' => 7.61,
        'lc_emp' => 12.56,
        'labpry' => 16.99,
      ),
      '0-9' => 
      array (
        'ent' => 5740.0,
        'emp' => 11358.0,
        'turn_emp' => 32.25,
        'gor' => 15.7,
        'lc_emp' => 8.13,
        'labpry' => 13.38,
      ),
      '10-19' => 
      array (
        'ent' => 296.0,
        'emp' => 3975.0,
        'turn_emp' => 48.86,
        'gor' => 8.63,
        'lc_emp' => 10.35,
        'labpry' => 14.84,
      ),
      '20-49' => 
      array (
        'ent' => 215.0,
        'emp' => 6524.0,
        'turn_emp' => 52.81,
        'gor' => 10.21,
        'lc_emp' => 11.4,
        'labpry' => 17.12,
      ),
      '50-249' => 
      array (
        'ent' => 118.0,
        'emp' => 12592.0,
        'turn_emp' => 55.73,
        'gor' => 6.31,
        'lc_emp' => 13.69,
        'labpry' => 17.63,
      ),
      'GE250' => 
      array (
        'ent' => 22.0,
        'emp' => 16565.0,
        'turn_emp' => 66.76,
        'gor' => 4.77,
        'lc_emp' => 15.73,
        'labpry' => 19.44,
      ),
    ),
    'C32' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 6626.0,
        'emp' => 22277.0,
        'turn_emp' => 45.2,
        'gor' => 15.24,
        'lc_emp' => 11.62,
        'labpry' => 18.88,
      ),
      '0-9' => 
      array (
        'ent' => 6374.0,
        'emp' => 9662.0,
        'turn_emp' => 26.25,
        'gor' => 16.57,
        'lc_emp' => 6.41,
        'labpry' => 10.95,
      ),
      '10-19' => 
      array (
        'ent' => 119.0,
        'emp' => 1556.0,
        'turn_emp' => 73.11,
        'gor' => 16.1,
        'lc_emp' => 16.26,
        'labpry' => 28.47,
      ),
      '20-49' => 
      array (
        'ent' => 80.0,
        'emp' => 2305.0,
        'turn_emp' => 52.2,
        'gor' => 17.1,
        'lc_emp' => 13.44,
        'labpry' => 22.76,
      ),
      '50-249' => 
      array (
        'ent' => 45.0,
        'emp' => 4845.0,
        'turn_emp' => 53.21,
        'gor' => 10.83,
        'lc_emp' => 16.25,
        'labpry' => 22.59,
      ),
      'GE250' => 
      array (
        'ent' => 8.0,
        'emp' => 3909.0,
        'turn_emp' => 66.89,
        'gor' => 17.05,
        'lc_emp' => 15.85,
        'labpry' => 27.78,
      ),
    ),
    'C33' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 4460.0,
        'emp' => 25197.0,
        'turn_emp' => 63.26,
        'gor' => 13.72,
        'lc_emp' => 18.32,
        'labpry' => 27.6,
      ),
      '0-9' => 
      array (
        'ent' => 4094.0,
        'emp' => 6983.0,
        'turn_emp' => 56.27,
        'gor' => 27.68,
        'lc_emp' => 8.95,
        'labpry' => 24.74,
      ),
      '10-19' => 
      array (
        'ent' => 181.0,
        'emp' => 2444.0,
        'turn_emp' => 82.17,
        'gor' => 17.86,
        'lc_emp' => 23.56,
        'labpry' => 38.96,
      ),
      '20-49' => 
      array (
        'ent' => 120.0,
        'emp' => 3508.0,
        'turn_emp' => 87.15,
        'gor' => 16.55,
        'lc_emp' => 19.0,
        'labpry' => 34.03,
      ),
      '50-249' => 
      array (
        'ent' => 55.0,
        'emp' => 5120.0,
        'turn_emp' => 70.89,
        'gor' => 11.62,
        'lc_emp' => 22.46,
        'labpry' => 31.44,
      ),
      'GE250' => 
      array (
        'ent' => 10.0,
        'emp' => 7142.0,
        'turn_emp' => 46.42,
        'gor' => -5.67,
        'lc_emp' => 22.41,
        'labpry' => 20.58,
      ),
    ),
    'D' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 1572.0,
        'emp' => 63001.0,
        'turn_emp' => 342.05,
        'gor' => 14.32,
        'lc_emp' => 29.76,
        'labpry' => 80.68,
      ),
      '0-9' => 
      array (
        'ent' => 1407.0,
        'emp' => 2379.0,
        'turn_emp' => 904.71,
        'gor' => 13.29,
        'lc_emp' => 14.98,
        'labpry' => 135.71,
      ),
      '10-19' => 
      array (
        'ent' => 58.0,
        'emp' => 769.0,
        'turn_emp' => 1598.66,
        'gor' => 5.01,
        'lc_emp' => 27.63,
        'labpry' => 108.62,
      ),
      '20-49' => 
      array (
        'ent' => 44.0,
        'emp' => 1262.0,
        'turn_emp' => 1103.08,
        'gor' => 9.79,
        'lc_emp' => 27.83,
        'labpry' => 136.62,
      ),
      '50-249' => 
      array (
        'ent' => 40.0,
        'emp' => 4211.0,
        'turn_emp' => 349.32,
        'gor' => 4.83,
        'lc_emp' => 23.28,
        'labpry' => 40.95,
      ),
      'GE250' => 
      array (
        'ent' => 23.0,
        'emp' => 54380.0,
        'turn_emp' => 281.44,
        'gor' => 16.54,
        'lc_emp' => 30.99,
        'labpry' => 79.65,
      ),
    ),
    'D35' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 1572.0,
        'emp' => 63001.0,
        'turn_emp' => 342.05,
        'gor' => 14.32,
        'lc_emp' => 29.76,
        'labpry' => 80.68,
      ),
      '0-9' => 
      array (
        'ent' => 1407.0,
        'emp' => 2379.0,
        'turn_emp' => 904.71,
        'gor' => 13.29,
        'lc_emp' => 14.98,
        'labpry' => 135.71,
      ),
      '10-19' => 
      array (
        'ent' => 58.0,
        'emp' => 769.0,
        'turn_emp' => 1598.66,
        'gor' => 5.01,
        'lc_emp' => 27.63,
        'labpry' => 108.62,
      ),
      '20-49' => 
      array (
        'ent' => 44.0,
        'emp' => 1262.0,
        'turn_emp' => 1103.08,
        'gor' => 9.79,
        'lc_emp' => 27.83,
        'labpry' => 136.62,
      ),
      '50-249' => 
      array (
        'ent' => 40.0,
        'emp' => 4211.0,
        'turn_emp' => 349.32,
        'gor' => 4.83,
        'lc_emp' => 23.28,
        'labpry' => 40.95,
      ),
      'GE250' => 
      array (
        'ent' => 23.0,
        'emp' => 54380.0,
        'turn_emp' => 281.44,
        'gor' => 16.54,
        'lc_emp' => 30.99,
        'labpry' => 79.65,
      ),
    ),
    'E' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 3419.0,
        'emp' => 87403.0,
        'turn_emp' => 65.4,
        'gor' => 14.46,
        'lc_emp' => 16.06,
        'labpry' => 26.09,
      ),
      '0-9' => 
      array (
        'ent' => 2732.0,
        'emp' => 6241.0,
        'turn_emp' => 89.45,
        'gor' => 12.84,
        'lc_emp' => 7.46,
        'labpry' => 19.14,
      ),
      '10-19' => 
      array (
        'ent' => 267.0,
        'emp' => 3593.0,
        'turn_emp' => 97.4,
        'gor' => 10.15,
        'lc_emp' => 12.48,
        'labpry' => 22.7,
      ),
      '20-49' => 
      array (
        'ent' => 215.0,
        'emp' => 6748.0,
        'turn_emp' => 99.49,
        'gor' => 12.13,
        'lc_emp' => 13.46,
        'labpry' => 25.94,
      ),
      '50-249' => 
      array (
        'ent' => 129.0,
        'emp' => 14657.0,
        'turn_emp' => 85.38,
        'gor' => 11.78,
        'lc_emp' => 15.77,
        'labpry' => 26.34,
      ),
      'GE250' => 
      array (
        'ent' => 76.0,
        'emp' => 56164.0,
        'turn_emp' => 51.37,
        'gor' => 17.01,
        'lc_emp' => 17.64,
        'labpry' => 27.02,
      ),
    ),
    'E36' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 361.0,
        'emp' => 34889.0,
        'turn_emp' => 47.34,
        'gor' => 21.38,
        'lc_emp' => 18.24,
        'labpry' => 29.07,
      ),
      '0-9' => 
      array (
        'ent' => 251.0,
        'emp' => 897.0,
        'turn_emp' => 21.07,
        'gor' => 5.39,
        'lc_emp' => 3.65,
        'labpry' => 4.88,
      ),
      '10-19' => 
      array (
        'ent' => 32.0,
        'emp' => 426.0,
        'turn_emp' => 24.49,
        'gor' => 13.25,
        'lc_emp' => 11.35,
        'labpry' => 14.99,
      ),
      '20-49' => 
      array (
        'ent' => 20.0,
        'emp' => 553.0,
        'turn_emp' => 33.5,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '50-249' => 
      array (
        'ent' => 15.0,
        'emp' => 1653.0,
        'turn_emp' => 36.08,
        'gor' => 5.21,
        'lc_emp' => 16.03,
        'labpry' => 18.5,
      ),
      'GE250' => 
      array (
        'ent' => 43.0,
        'emp' => 31360.0,
        'turn_emp' => 49.24,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'E37' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 310.0,
        'emp' => 1970.0,
        'turn_emp' => 65.0,
        'gor' => 29.19,
        'lc_emp' => 13.38,
        'labpry' => 32.71,
      ),
      '0-9' => 
      array (
        'ent' => 281.0,
        'emp' => 561.0,
        'turn_emp' => 52.34,
        'gor' => 33.83,
        'lc_emp' => 6.46,
        'labpry' => 24.3,
      ),
      '10-19' => 
      array (
        'ent' => 14.0,
        'emp' => 191.0,
        'turn_emp' => 100.55,
        'gor' => 31.24,
        'lc_emp' => 20.88,
        'labpry' => 52.87,
      ),
      '20-49' => 
      array (
        'ent' => 11.0,
        'emp' => 327.0,
        'turn_emp' => 64.43,
        'gor' => 35.35,
        'lc_emp' => 11.4,
        'labpry' => 34.5,
      ),
      '50-249' => 
      array (
        'ent' => 3.0,
        'emp' => 339.0,
        'turn_emp' => 95.65,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 1.0,
        'emp' => 552.0,
        'turn_emp' => 47.08,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'E38' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 2705.0,
        'emp' => 50028.0,
        'turn_emp' => 77.9,
        'gor' => 11.03,
        'lc_emp' => 14.68,
        'labpry' => 23.74,
      ),
      '0-9' => 
      array (
        'ent' => 2167.0,
        'emp' => 4720.0,
        'turn_emp' => 106.79,
        'gor' => 12.23,
        'lc_emp' => 8.27,
        'labpry' => 21.55,
      ),
      '10-19' => 
      array (
        'ent' => 217.0,
        'emp' => 2924.0,
        'turn_emp' => 108.85,
        'gor' => 8.68,
        'lc_emp' => 12.11,
        'labpry' => 21.87,
      ),
      '20-49' => 
      array (
        'ent' => 180.0,
        'emp' => 5755.0,
        'turn_emp' => 108.71,
        'gor' => 11.54,
        'lc_emp' => 13.58,
        'labpry' => 26.54,
      ),
      '50-249' => 
      array (
        'ent' => 109.0,
        'emp' => 12377.0,
        'turn_emp' => 91.62,
        'gor' => 11.29,
        'lc_emp' => 15.7,
        'labpry' => 26.54,
      ),
      'GE250' => 
      array (
        'ent' => 32.0,
        'emp' => 24252.0,
        'turn_emp' => 54.23,
        'gor' => 10.67,
        'lc_emp' => 15.97,
        'labpry' => 22.29,
      ),
    ),
    'E39' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 43.0,
        'emp' => 516.0,
        'turn_emp' => 76.57,
        'gor' => 16.57,
        'lc_emp' => 13.82,
        'labpry' => 27.01,
      ),
      '0-9' => 
      array (
        'ent' => 33.0,
        'emp' => 63.0,
        'turn_emp' => 94.01,
        'gor' => -15.87,
        'lc_emp' => 10.32,
        'labpry' => -4.34,
      ),
      '10-19' => 
      array (
        'ent' => 4.0,
        'emp' => 52.0,
        'turn_emp' => 39.44,
        'gor' => 26.04,
        'lc_emp' => 11.28,
        'labpry' => 22.03,
      ),
      '20-49' => 
      array (
        'ent' => 4.0,
        'emp' => 113.0,
        'turn_emp' => 54.26,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '50-249' => 
      array (
        'ent' => 2.0,
        'emp' => 288.0,
        'turn_emp' => 88.21,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 0.0,
        'emp' => 0.0,
        'turn_emp' => NULL,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'F' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 101203.0,
        'emp' => 496282.0,
        'turn_emp' => 97.02,
        'gor' => 17.91,
        'lc_emp' => 14.7,
        'labpry' => 32.54,
      ),
      '0-9' => 
      array (
        'ent' => 92408.0,
        'emp' => 180546.0,
        'turn_emp' => 65.74,
        'gor' => 24.37,
        'lc_emp' => 8.67,
        'labpry' => 24.92,
      ),
      '10-19' => 
      array (
        'ent' => 4908.0,
        'emp' => 65432.0,
        'turn_emp' => 91.04,
        'gor' => 17.83,
        'lc_emp' => 15.06,
        'labpry' => 31.72,
      ),
      '20-49' => 
      array (
        'ent' => 2777.0,
        'emp' => 83101.0,
        'turn_emp' => 96.59,
        'gor' => 18.17,
        'lc_emp' => 15.19,
        'labpry' => 33.2,
      ),
      '50-249' => 
      array (
        'ent' => 1012.0,
        'emp' => 104265.0,
        'turn_emp' => 130.1,
        'gor' => 10.92,
        'lc_emp' => 18.45,
        'labpry' => 33.31,
      ),
      'GE250' => 
      array (
        'ent' => 98.0,
        'emp' => 62938.0,
        'turn_emp' => 138.75,
        'gor' => 19.78,
        'lc_emp' => 24.79,
        'labpry' => 53.13,
      ),
    ),
    'F41' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 48665.0,
        'emp' => 231722.0,
        'turn_emp' => 101.75,
        'gor' => 18.61,
        'lc_emp' => 13.48,
        'labpry' => 32.86,
      ),
      '0-9' => 
      array (
        'ent' => 44212.0,
        'emp' => 91522.0,
        'turn_emp' => 71.59,
        'gor' => 27.34,
        'lc_emp' => 8.3,
        'labpry' => 28.09,
      ),
      '10-19' => 
      array (
        'ent' => 2581.0,
        'emp' => 34246.0,
        'turn_emp' => 97.53,
        'gor' => 16.23,
        'lc_emp' => 15.0,
        'labpry' => 31.25,
      ),
      '20-49' => 
      array (
        'ent' => 1387.0,
        'emp' => 41502.0,
        'turn_emp' => 100.51,
        'gor' => 21.42,
        'lc_emp' => 14.28,
        'labpry' => 36.24,
      ),
      '50-249' => 
      array (
        'ent' => 446.0,
        'emp' => 43789.0,
        'turn_emp' => 123.81,
        'gor' => 12.7,
        'lc_emp' => 17.18,
        'labpry' => 33.59,
      ),
      'GE250' => 
      array (
        'ent' => 39.0,
        'emp' => 20663.0,
        'turn_emp' => 198.13,
        'gor' => 11.55,
        'lc_emp' => 24.42,
        'labpry' => 48.37,
      ),
    ),
    'F42' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 4569.0,
        'emp' => 92196.0,
        'turn_emp' => 142.61,
        'gor' => 17.55,
        'lc_emp' => 19.87,
        'labpry' => 45.51,
      ),
      '0-9' => 
      array (
        'ent' => 3417.0,
        'emp' => 8906.0,
        'turn_emp' => 214.69,
        'gor' => 15.69,
        'lc_emp' => 9.61,
        'labpry' => 43.56,
      ),
      '10-19' => 
      array (
        'ent' => 465.0,
        'emp' => 6272.0,
        'turn_emp' => 122.91,
        'gor' => 22.25,
        'lc_emp' => 18.05,
        'labpry' => 45.89,
      ),
      '20-49' => 
      array (
        'ent' => 374.0,
        'emp' => 11454.0,
        'turn_emp' => 126.94,
        'gor' => 13.31,
        'lc_emp' => 16.59,
        'labpry' => 33.95,
      ),
      '50-249' => 
      array (
        'ent' => 269.0,
        'emp' => 31112.0,
        'turn_emp' => 168.4,
        'gor' => 9.53,
        'lc_emp' => 18.53,
        'labpry' => 35.19,
      ),
      'GE250' => 
      array (
        'ent' => 44.0,
        'emp' => 34452.0,
        'turn_emp' => 109.47,
        'gor' => 30.3,
        'lc_emp' => 25.16,
        'labpry' => 59.11,
      ),
    ),
    'F43' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 47969.0,
        'emp' => 172364.0,
        'turn_emp' => 66.27,
        'gor' => 16.86,
        'lc_emp' => 13.59,
        'labpry' => 25.18,
      ),
      '0-9' => 
      array (
        'ent' => 44779.0,
        'emp' => 80118.0,
        'turn_emp' => 42.49,
        'gor' => 23.51,
        'lc_emp' => 8.98,
        'labpry' => 19.23,
      ),
      '10-19' => 
      array (
        'ent' => 1862.0,
        'emp' => 24914.0,
        'turn_emp' => 74.11,
        'gor' => 18.87,
        'lc_emp' => 14.39,
        'labpry' => 28.8,
      ),
      '20-49' => 
      array (
        'ent' => 1016.0,
        'emp' => 30145.0,
        'turn_emp' => 79.67,
        'gor' => 15.48,
        'lc_emp' => 15.92,
        'labpry' => 28.74,
      ),
      '50-249' => 
      array (
        'ent' => 297.0,
        'emp' => 29364.0,
        'turn_emp' => 98.89,
        'gor' => 10.12,
        'lc_emp' => 20.26,
        'labpry' => 30.92,
      ),
      'GE250' => 
      array (
        'ent' => 15.0,
        'emp' => 7823.0,
        'turn_emp' => 110.87,
        'gor' => 12.9,
        'lc_emp' => 24.16,
        'labpry' => 39.35,
      ),
    ),
    'G' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 266516.0,
        'emp' => 997127.0,
        'turn_emp' => 200.13,
        'gor' => 6.43,
        'lc_emp' => 13.74,
        'labpry' => 27.03,
      ),
      '0-9' => 
      array (
        'ent' => 254042.0,
        'emp' => 417121.0,
        'turn_emp' => 96.07,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 16.69,
      ),
      '10-19' => 
      array (
        'ent' => 7162.0,
        'emp' => 94371.0,
        'turn_emp' => 188.24,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 29.7,
      ),
      '20-49' => 
      array (
        'ent' => 3730.0,
        'emp' => 112002.0,
        'turn_emp' => 240.98,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 30.13,
      ),
      '50-249' => 
      array (
        'ent' => 1370.0,
        'emp' => 132156.0,
        'turn_emp' => 306.5,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 41.02,
      ),
      'GE250' => 
      array (
        'ent' => 212.0,
        'emp' => 241477.0,
        'turn_emp' => 307.35,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 34.75,
      ),
    ),
    'G45' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 34298.0,
        'emp' => 111973.0,
        'turn_emp' => 184.37,
        'gor' => 7.81,
        'lc_emp' => 12.58,
        'labpry' => 27.35,
      ),
      '0-9' => 
      array (
        'ent' => 32686.0,
        'emp' => 57000.0,
        'turn_emp' => 83.4,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 14.15,
      ),
      '10-19' => 
      array (
        'ent' => 923.0,
        'emp' => 11918.0,
        'turn_emp' => 114.84,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 24.27,
      ),
      '20-49' => 
      array (
        'ent' => 520.0,
        'emp' => 15537.0,
        'turn_emp' => 214.61,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 35.22,
      ),
      '50-249' => 
      array (
        'ent' => 152.0,
        'emp' => 15188.0,
        'turn_emp' => 338.78,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 47.51,
      ),
      'GE250' => 
      array (
        'ent' => 17.0,
        'emp' => 12330.0,
        'turn_emp' => 490.03,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 56.63,
      ),
    ),
    'G46' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 61162.0,
        'emp' => 319854.0,
        'turn_emp' => 305.7,
        'gor' => 6.49,
        'lc_emp' => 18.2,
        'labpry' => 38.6,
      ),
      '0-9' => 
      array (
        'ent' => 55732.0,
        'emp' => 100405.0,
        'turn_emp' => 218.99,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 35.75,
      ),
      '10-19' => 
      array (
        'ent' => 2806.0,
        'emp' => 37452.0,
        'turn_emp' => 286.51,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 40.32,
      ),
      '20-49' => 
      array (
        'ent' => 1778.0,
        'emp' => 54495.0,
        'turn_emp' => 326.03,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 35.65,
      ),
      '50-249' => 
      array (
        'ent' => 760.0,
        'emp' => 73123.0,
        'turn_emp' => 376.05,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 49.94,
      ),
      'GE250' => 
      array (
        'ent' => 86.0,
        'emp' => 54379.0,
        'turn_emp' => 364.07,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 30.39,
      ),
    ),
    'G47' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 171056.0,
        'emp' => 565300.0,
        'turn_emp' => 143.52,
        'gor' => 6.0,
        'lc_emp' => 11.44,
        'labpry' => 20.41,
      ),
      '0-9' => 
      array (
        'ent' => 165624.0,
        'emp' => 259716.0,
        'turn_emp' => 51.34,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 9.87,
      ),
      '10-19' => 
      array (
        'ent' => 3433.0,
        'emp' => 45001.0,
        'turn_emp' => 125.89,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 22.3,
      ),
      '20-49' => 
      array (
        'ent' => 1432.0,
        'emp' => 41970.0,
        'turn_emp' => 140.33,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 21.08,
      ),
      '50-249' => 
      array (
        'ent' => 458.0,
        'emp' => 43845.0,
        'turn_emp' => 179.35,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 23.9,
      ),
      'GE250' => 
      array (
        'ent' => 109.0,
        'emp' => 174768.0,
        'turn_emp' => 276.81,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 34.56,
      ),
    ),
    'H' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 106543.0,
        'emp' => 439497.0,
        'turn_emp' => 70.13,
        'gor' => 10.45,
        'lc_emp' => 14.43,
        'labpry' => 22.37,
      ),
      '0-9' => 
      array (
        'ent' => 101792.0,
        'emp' => 152331.0,
        'turn_emp' => 50.55,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 12.82,
      ),
      '10-19' => 
      array (
        'ent' => 2523.0,
        'emp' => 34143.0,
        'turn_emp' => 117.93,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 27.74,
      ),
      '20-49' => 
      array (
        'ent' => 1487.0,
        'emp' => 44583.0,
        'turn_emp' => 110.74,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 27.11,
      ),
      '50-249' => 
      array (
        'ent' => 613.0,
        'emp' => 60532.0,
        'turn_emp' => 101.27,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 27.34,
      ),
      'GE250' => 
      array (
        'ent' => 128.0,
        'emp' => 147908.0,
        'turn_emp' => 54.28,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 27.5,
      ),
    ),
    'H49' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 90441.0,
        'emp' => 303607.0,
        'turn_emp' => 65.71,
        'gor' => 13.27,
        'lc_emp' => 12.01,
        'labpry' => 21.21,
      ),
      '0-9' => 
      array (
        'ent' => 86762.0,
        'emp' => 130493.0,
        'turn_emp' => 45.35,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 11.54,
      ),
      '10-19' => 
      array (
        'ent' => 2044.0,
        'emp' => 27488.0,
        'turn_emp' => 111.29,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 27.72,
      ),
      '20-49' => 
      array (
        'ent' => 1123.0,
        'emp' => 33702.0,
        'turn_emp' => 98.36,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 25.29,
      ),
      '50-249' => 
      array (
        'ent' => 434.0,
        'emp' => 41935.0,
        'turn_emp' => 92.5,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 24.78,
      ),
      'GE250' => 
      array (
        'ent' => 78.0,
        'emp' => 69989.0,
        'turn_emp' => 54.01,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 32.57,
      ),
    ),
    'H50' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 436.0,
        'emp' => 2938.0,
        'turn_emp' => 95.12,
        'gor' => 16.58,
        'lc_emp' => 19.96,
        'labpry' => 36.4,
      ),
      '0-9' => 
      array (
        'ent' => 398.0,
        'emp' => 639.0,
        'turn_emp' => 66.48,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 13.83,
      ),
      '10-19' => 
      array (
        'ent' => 15.0,
        'emp' => 185.0,
        'turn_emp' => 219.54,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 32.97,
      ),
      '20-49' => 
      array (
        'ent' => 12.0,
        'emp' => 356.0,
        'turn_emp' => 80.36,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 27.79,
      ),
      '50-249' => 
      array (
        'ent' => 10.0,
        'emp' => 1043.0,
        'turn_emp' => 98.09,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 1.0,
        'emp' => 715.0,
        'turn_emp' => 91.54,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'H51' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 115.0,
        'emp' => 3987.0,
        'turn_emp' => 236.35,
        'gor' => 5.94,
        'lc_emp' => 34.96,
        'labpry' => 51.82,
      ),
      '0-9' => 
      array (
        'ent' => 88.0,
        'emp' => 173.0,
        'turn_emp' => 349.5,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 34.46,
      ),
      '10-19' => 
      array (
        'ent' => 9.0,
        'emp' => 129.0,
        'turn_emp' => 265.75,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 50.82,
      ),
      '20-49' => 
      array (
        'ent' => 5.0,
        'emp' => 152.0,
        'turn_emp' => 818.78,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 42.19,
      ),
      '50-249' => 
      array (
        'ent' => 11.0,
        'emp' => 1055.0,
        'turn_emp' => 367.01,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 2.0,
        'emp' => 2478.0,
        'turn_emp' => 135.56,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'H52' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 5360.0,
        'emp' => 76743.0,
        'turn_emp' => 98.83,
        'gor' => 3.36,
        'lc_emp' => 24.82,
        'labpry' => 29.28,
      ),
      '0-9' => 
      array (
        'ent' => 4737.0,
        'emp' => 8726.0,
        'turn_emp' => 162.25,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 37.62,
      ),
      '10-19' => 
      array (
        'ent' => 273.0,
        'emp' => 3827.0,
        'turn_emp' => 197.6,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 34.99,
      ),
      '20-49' => 
      array (
        'ent' => 193.0,
        'emp' => 5874.0,
        'turn_emp' => 221.33,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 45.1,
      ),
      '50-249' => 
      array (
        'ent' => 120.0,
        'emp' => 12875.0,
        'turn_emp' => 120.18,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 35.17,
      ),
      'GE250' => 
      array (
        'ent' => 37.0,
        'emp' => 45441.0,
        'turn_emp' => 56.46,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 23.48,
      ),
    ),
    'H53' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 10191.0,
        'emp' => 52222.0,
        'turn_emp' => 39.56,
        'gor' => 10.55,
        'lc_emp' => 11.42,
        'labpry' => 15.92,
      ),
      '0-9' => 
      array (
        'ent' => 9807.0,
        'emp' => 12300.0,
        'turn_emp' => 21.49,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 8.41,
      ),
      '10-19' => 
      array (
        'ent' => 182.0,
        'emp' => 2514.0,
        'turn_emp' => 54.26,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 15.29,
      ),
      '20-49' => 
      array (
        'ent' => 154.0,
        'emp' => 4499.0,
        'turn_emp' => 37.62,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 16.74,
      ),
      '50-249' => 
      array (
        'ent' => 38.0,
        'emp' => 3624.0,
        'turn_emp' => 59.08,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 19.86,
      ),
      'GE250' => 
      array (
        'ent' => 10.0,
        'emp' => 29285.0,
        'turn_emp' => 43.77,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 18.51,
      ),
    ),
    'I' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 44799.0,
        'emp' => 208899.0,
        'turn_emp' => 45.49,
        'gor' => 11.17,
        'lc_emp' => 10.61,
        'labpry' => 16.0,
      ),
      '0-9' => 
      array (
        'ent' => 40522.0,
        'emp' => 77641.0,
        'turn_emp' => 33.84,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 9.5,
      ),
      '10-19' => 
      array (
        'ent' => 2479.0,
        'emp' => 33419.0,
        'turn_emp' => 49.72,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 17.39,
      ),
      '20-49' => 
      array (
        'ent' => 1420.0,
        'emp' => 41999.0,
        'turn_emp' => 47.19,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 17.24,
      ),
      '50-249' => 
      array (
        'ent' => 348.0,
        'emp' => 32923.0,
        'turn_emp' => 55.47,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 21.78,
      ),
      'GE250' => 
      array (
        'ent' => 30.0,
        'emp' => 22917.0,
        'turn_emp' => 61.4,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 25.41,
      ),
    ),
    'I55' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 14834.0,
        'emp' => 57084.0,
        'turn_emp' => 43.57,
        'gor' => 17.19,
        'lc_emp' => 11.5,
        'labpry' => 19.34,
      ),
      '0-9' => 
      array (
        'ent' => 13854.0,
        'emp' => 21046.0,
        'turn_emp' => 31.43,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 10.49,
      ),
      '10-19' => 
      array (
        'ent' => 482.0,
        'emp' => 6562.0,
        'turn_emp' => 42.71,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 18.53,
      ),
      '20-49' => 
      array (
        'ent' => 349.0,
        'emp' => 10447.0,
        'turn_emp' => 48.13,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 21.37,
      ),
      '50-249' => 
      array (
        'ent' => 137.0,
        'emp' => 13332.0,
        'turn_emp' => 53.48,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 26.62,
      ),
      'GE250' => 
      array (
        'ent' => 12.0,
        'emp' => 5697.0,
        'turn_emp' => 57.85,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 32.2,
      ),
    ),
    'I56' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 29965.0,
        'emp' => 151815.0,
        'turn_emp' => 46.22,
        'gor' => 9.04,
        'lc_emp' => 10.27,
        'labpry' => 14.74,
      ),
      '0-9' => 
      array (
        'ent' => 26668.0,
        'emp' => 56595.0,
        'turn_emp' => 34.73,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 9.13,
      ),
      '10-19' => 
      array (
        'ent' => 1997.0,
        'emp' => 26857.0,
        'turn_emp' => 51.43,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 17.11,
      ),
      '20-49' => 
      array (
        'ent' => 1071.0,
        'emp' => 31552.0,
        'turn_emp' => 46.88,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 15.87,
      ),
      '50-249' => 
      array (
        'ent' => 211.0,
        'emp' => 19591.0,
        'turn_emp' => 56.83,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 18.49,
      ),
      'GE250' => 
      array (
        'ent' => 18.0,
        'emp' => 17220.0,
        'turn_emp' => 62.57,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 23.16,
      ),
    ),
    'J' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 63423.0,
        'emp' => 278487.0,
        'turn_emp' => 89.52,
        'gor' => 19.22,
        'lc_emp' => 32.43,
        'labpry' => 50.61,
      ),
      '0-9' => 
      array (
        'ent' => 61382.0,
        'emp' => 76164.0,
        'turn_emp' => 62.96,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 35.26,
      ),
      '10-19' => 
      array (
        'ent' => 857.0,
        'emp' => 11523.0,
        'turn_emp' => 111.37,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 48.69,
      ),
      '20-49' => 
      array (
        'ent' => 635.0,
        'emp' => 19976.0,
        'turn_emp' => 109.19,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 50.88,
      ),
      '50-249' => 
      array (
        'ent' => 415.0,
        'emp' => 42886.0,
        'turn_emp' => 92.16,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 54.73,
      ),
      'GE250' => 
      array (
        'ent' => 134.0,
        'emp' => 127938.0,
        'turn_emp' => 99.41,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 58.5,
      ),
    ),
    'J58' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 3770.0,
        'emp' => 25567.0,
        'turn_emp' => 110.94,
        'gor' => 12.7,
        'lc_emp' => 41.81,
        'labpry' => 57.09,
      ),
      '0-9' => 
      array (
        'ent' => 3498.0,
        'emp' => 5143.0,
        'turn_emp' => 50.55,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 26.27,
      ),
      '10-19' => 
      array (
        'ent' => 125.0,
        'emp' => 1662.0,
        'turn_emp' => 86.01,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 35.79,
      ),
      '20-49' => 
      array (
        'ent' => 83.0,
        'emp' => 2498.0,
        'turn_emp' => 140.26,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 53.03,
      ),
      '50-249' => 
      array (
        'ent' => 52.0,
        'emp' => 4869.0,
        'turn_emp' => 80.29,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 50.0,
      ),
      'GE250' => 
      array (
        'ent' => 12.0,
        'emp' => 11395.0,
        'turn_emp' => 148.5,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 78.03,
      ),
    ),
    'J59' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 4899.0,
        'emp' => 7784.0,
        'turn_emp' => 82.75,
        'gor' => 15.73,
        'lc_emp' => 14.85,
        'labpry' => 28.31,
      ),
      '0-9' => 
      array (
        'ent' => 4842.0,
        'emp' => 5820.0,
        'turn_emp' => 65.2,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 24.65,
      ),
      '10-19' => 
      array (
        'ent' => 25.0,
        'emp' => 335.0,
        'turn_emp' => 172.65,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 52.9,
      ),
      '20-49' => 
      array (
        'ent' => 24.0,
        'emp' => 759.0,
        'turn_emp' => 114.66,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 34.02,
      ),
      '50-249' => 
      array (
        'ent' => 8.0,
        'emp' => 870.0,
        'turn_emp' => 137.68,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 38.33,
      ),
      'GE250' => 
      array (
        'ent' => 0.0,
        'emp' => 0.0,
        'turn_emp' => NULL,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'J60' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 368.0,
        'emp' => 8963.0,
        'turn_emp' => 75.45,
        'gor' => 12.81,
        'lc_emp' => 27.91,
        'labpry' => 38.43,
      ),
      '0-9' => 
      array (
        'ent' => 325.0,
        'emp' => 638.0,
        'turn_emp' => 40.56,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 12.57,
      ),
      '10-19' => 
      array (
        'ent' => 16.0,
        'emp' => 214.0,
        'turn_emp' => 43.39,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '20-49' => 
      array (
        'ent' => 12.0,
        'emp' => 375.0,
        'turn_emp' => 101.77,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '50-249' => 
      array (
        'ent' => 8.0,
        'emp' => 1031.0,
        'turn_emp' => 127.62,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 85.76,
      ),
      'GE250' => 
      array (
        'ent' => 7.0,
        'emp' => 6705.0,
        'turn_emp' => 70.29,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 34.77,
      ),
    ),
    'J61' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 1944.0,
        'emp' => 31937.0,
        'turn_emp' => 163.71,
        'gor' => 22.65,
        'lc_emp' => 25.63,
        'labpry' => 63.47,
      ),
      '0-9' => 
      array (
        'ent' => 1810.0,
        'emp' => 3127.0,
        'turn_emp' => 77.82,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 33.27,
      ),
      '10-19' => 
      array (
        'ent' => 62.0,
        'emp' => 849.0,
        'turn_emp' => 123.23,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 40.05,
      ),
      '20-49' => 
      array (
        'ent' => 44.0,
        'emp' => 1390.0,
        'turn_emp' => 226.51,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 72.87,
      ),
      '50-249' => 
      array (
        'ent' => 18.0,
        'emp' => 1888.0,
        'turn_emp' => 114.06,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 49.31,
      ),
      'GE250' => 
      array (
        'ent' => 10.0,
        'emp' => 24683.0,
        'turn_emp' => 176.24,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 68.65,
      ),
    ),
    'J62' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 45187.0,
        'emp' => 180295.0,
        'turn_emp' => 77.08,
        'gor' => 18.96,
        'lc_emp' => 34.8,
        'labpry' => 50.48,
      ),
      '0-9' => 
      array (
        'ent' => 43850.0,
        'emp' => 52480.0,
        'turn_emp' => 63.5,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 37.78,
      ),
      '10-19' => 
      array (
        'ent' => 531.0,
        'emp' => 7159.0,
        'turn_emp' => 117.63,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 53.59,
      ),
      '20-49' => 
      array (
        'ent' => 411.0,
        'emp' => 13080.0,
        'turn_emp' => 95.12,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 51.21,
      ),
      '50-249' => 
      array (
        'ent' => 299.0,
        'emp' => 31366.0,
        'turn_emp' => 85.44,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 55.14,
      ),
      'GE250' => 
      array (
        'ent' => 96.0,
        'emp' => 76210.0,
        'turn_emp' => 76.09,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 56.88,
      ),
    ),
    'J63' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 7255.0,
        'emp' => 23941.0,
        'turn_emp' => 68.85,
        'gor' => 25.8,
        'lc_emp' => 21.0,
        'labpry' => 39.39,
      ),
      '0-9' => 
      array (
        'ent' => 7057.0,
        'emp' => 8956.0,
        'turn_emp' => 61.91,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 34.9,
      ),
      '10-19' => 
      array (
        'ent' => 98.0,
        'emp' => 1304.0,
        'turn_emp' => 96.99,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '20-49' => 
      array (
        'ent' => 61.0,
        'emp' => 1874.0,
        'turn_emp' => 78.21,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '50-249' => 
      array (
        'ent' => 30.0,
        'emp' => 2862.0,
        'turn_emp' => 144.98,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 55.64,
      ),
      'GE250' => 
      array (
        'ent' => 9.0,
        'emp' => 8945.0,
        'turn_emp' => 45.37,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 37.2,
      ),
    ),
    'K' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 15071.0,
        'emp' => 100060.0,
        'turn_emp' => 198.82,
        'gor' => 63.38,
        'lc_emp' => 27.34,
        'labpry' => 154.28,
      ),
      '0-9' => 
      array (
        'ent' => 14475.0,
        'emp' => 19770.0,
        'turn_emp' => 74.61,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 47.2,
      ),
      '10-19' => 
      array (
        'ent' => 275.0,
        'emp' => 3536.0,
        'turn_emp' => 117.27,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 72.8,
      ),
      '20-49' => 
      array (
        'ent' => 180.0,
        'emp' => 5738.0,
        'turn_emp' => 165.46,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 117.02,
      ),
      '50-249' => 
      array (
        'ent' => 103.0,
        'emp' => 10945.0,
        'turn_emp' => 224.69,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 183.36,
      ),
      'GE250' => 
      array (
        'ent' => 38.0,
        'emp' => 60071.0,
        'turn_emp' => 242.98,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 192.58,
      ),
    ),
    'K64' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 2123.0,
        'emp' => 66286.0,
        'turn_emp' => 205.46,
        'gor' => 62.68,
        'lc_emp' => 33.49,
        'labpry' => 163.41,
      ),
      '0-9' => 
      array (
        'ent' => 1865.0,
        'emp' => 3813.0,
        'turn_emp' => 179.64,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '10-19' => 
      array (
        'ent' => 89.0,
        'emp' => 1191.0,
        'turn_emp' => 123.86,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '20-49' => 
      array (
        'ent' => 83.0,
        'emp' => 2801.0,
        'turn_emp' => 98.13,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 61.3,
      ),
      '50-249' => 
      array (
        'ent' => 61.0,
        'emp' => 6220.0,
        'turn_emp' => 243.26,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 25.0,
        'emp' => 52261.0,
        'turn_emp' => 210.46,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 167.48,
      ),
    ),
    'K65' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 54.0,
        'emp' => 8432.0,
        'turn_emp' => 574.25,
        'gor' => 70.99,
        'lc_emp' => 32.71,
        'labpry' => 441.59,
      ),
      '0-9' => 
      array (
        'ent' => 7.0,
        'emp' => 22.0,
        'turn_emp' => 10063.07,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '10-19' => 
      array (
        'ent' => 6.0,
        'emp' => 85.0,
        'turn_emp' => 597.99,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '20-49' => 
      array (
        'ent' => 17.0,
        'emp' => 589.0,
        'turn_emp' => 747.85,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 578.77,
      ),
      '50-249' => 
      array (
        'ent' => 15.0,
        'emp' => 1561.0,
        'turn_emp' => 373.06,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 9.0,
        'emp' => 6175.0,
        'turn_emp' => 574.42,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 449.62,
      ),
    ),
    'K66' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 12894.0,
        'emp' => 25342.0,
        'turn_emp' => 56.56,
        'gor' => 44.25,
        'lc_emp' => 9.48,
        'labpry' => 34.81,
      ),
      '0-9' => 
      array (
        'ent' => 12603.0,
        'emp' => 15935.0,
        'turn_emp' => 35.69,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 18.29,
      ),
      '10-19' => 
      array (
        'ent' => 180.0,
        'emp' => 2260.0,
        'turn_emp' => 95.72,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 61.74,
      ),
      '20-49' => 
      array (
        'ent' => 80.0,
        'emp' => 2348.0,
        'turn_emp' => 99.68,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 67.65,
      ),
      '50-249' => 
      array (
        'ent' => 27.0,
        'emp' => 3164.0,
        'turn_emp' => 114.98,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 80.01,
      ),
      'GE250' => 
      array (
        'ent' => 4.0,
        'emp' => 1635.0,
        'turn_emp' => 30.82,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 24.05,
      ),
    ),
    'L' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 29735.0,
        'emp' => 56050.0,
        'turn_emp' => 97.37,
        'gor' => 48.27,
        'lc_emp' => 10.53,
        'labpry' => 57.85,
      ),
      '0-9' => 
      array (
        'ent' => 29164.0,
        'emp' => 38269.0,
        'turn_emp' => 86.3,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 51.82,
      ),
      '10-19' => 
      array (
        'ent' => 356.0,
        'emp' => 4732.0,
        'turn_emp' => 151.16,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 86.79,
      ),
      '20-49' => 
      array (
        'ent' => 161.0,
        'emp' => 4779.0,
        'turn_emp' => 158.13,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 97.22,
      ),
      '50-249' => 
      array (
        'ent' => 49.0,
        'emp' => 4357.0,
        'turn_emp' => 112.4,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 61.78,
      ),
      'GE250' => 
      array (
        'ent' => 5.0,
        'emp' => 3913.0,
        'turn_emp' => 49.66,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 29.33,
      ),
    ),
    'L68' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 29735.0,
        'emp' => 56050.0,
        'turn_emp' => 97.37,
        'gor' => 48.27,
        'lc_emp' => 10.53,
        'labpry' => 57.85,
      ),
      '0-9' => 
      array (
        'ent' => 29164.0,
        'emp' => 38269.0,
        'turn_emp' => 86.3,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 51.82,
      ),
      '10-19' => 
      array (
        'ent' => 356.0,
        'emp' => 4732.0,
        'turn_emp' => 151.16,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 86.79,
      ),
      '20-49' => 
      array (
        'ent' => 161.0,
        'emp' => 4779.0,
        'turn_emp' => 158.13,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 97.22,
      ),
      '50-249' => 
      array (
        'ent' => 49.0,
        'emp' => 4357.0,
        'turn_emp' => 112.4,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 61.78,
      ),
      'GE250' => 
      array (
        'ent' => 5.0,
        'emp' => 3913.0,
        'turn_emp' => 49.66,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 29.33,
      ),
    ),
    'M' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 120118.0,
        'emp' => 279661.0,
        'turn_emp' => 64.33,
        'gor' => 19.96,
        'lc_emp' => 15.98,
        'labpry' => 29.3,
      ),
      '0-9' => 
      array (
        'ent' => 117516.0,
        'emp' => 161102.0,
        'turn_emp' => 45.85,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 21.8,
      ),
      '10-19' => 
      array (
        'ent' => 1449.0,
        'emp' => 19249.0,
        'turn_emp' => 101.32,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 41.04,
      ),
      '20-49' => 
      array (
        'ent' => 769.0,
        'emp' => 22604.0,
        'turn_emp' => 100.1,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 38.36,
      ),
      '50-249' => 
      array (
        'ent' => 312.0,
        'emp' => 32447.0,
        'turn_emp' => 104.85,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 38.58,
      ),
      'GE250' => 
      array (
        'ent' => 72.0,
        'emp' => 44259.0,
        'turn_emp' => 67.56,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 40.08,
      ),
    ),
    'M69' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 12868.0,
        'emp' => 26685.0,
        'turn_emp' => 45.26,
        'gor' => 33.4,
        'lc_emp' => 14.4,
        'labpry' => 30.0,
      ),
      '0-9' => 
      array (
        'ent' => 12686.0,
        'emp' => 19709.0,
        'turn_emp' => 35.88,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 25.05,
      ),
      '10-19' => 
      array (
        'ent' => 121.0,
        'emp' => 1545.0,
        'turn_emp' => 34.83,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 27.57,
      ),
      '20-49' => 
      array (
        'ent' => 43.0,
        'emp' => 1269.0,
        'turn_emp' => 56.14,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 39.87,
      ),
      '50-249' => 
      array (
        'ent' => 13.0,
        'emp' => 1586.0,
        'turn_emp' => 78.09,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 48.62,
      ),
      'GE250' => 
      array (
        'ent' => 5.0,
        'emp' => 2576.0,
        'turn_emp' => 97.66,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 53.06,
      ),
    ),
    'M70' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 27999.0,
        'emp' => 60685.0,
        'turn_emp' => 70.02,
        'gor' => 18.55,
        'lc_emp' => 18.15,
        'labpry' => 31.67,
      ),
      '0-9' => 
      array (
        'ent' => 27490.0,
        'emp' => 32859.0,
        'turn_emp' => 55.03,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 21.82,
      ),
      '10-19' => 
      array (
        'ent' => 257.0,
        'emp' => 3478.0,
        'turn_emp' => 131.68,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 44.16,
      ),
      '20-49' => 
      array (
        'ent' => 166.0,
        'emp' => 4943.0,
        'turn_emp' => 90.47,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 39.83,
      ),
      '50-249' => 
      array (
        'ent' => 70.0,
        'emp' => 7888.0,
        'turn_emp' => 96.97,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 40.9,
      ),
      'GE250' => 
      array (
        'ent' => 16.0,
        'emp' => 11517.0,
        'turn_emp' => 66.93,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 46.17,
      ),
    ),
    'M71' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 32287.0,
        'emp' => 96348.0,
        'turn_emp' => 63.18,
        'gor' => 20.84,
        'lc_emp' => 17.16,
        'labpry' => 30.87,
      ),
      '0-9' => 
      array (
        'ent' => 31193.0,
        'emp' => 48322.0,
        'turn_emp' => 45.01,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 24.57,
      ),
      '10-19' => 
      array (
        'ent' => 639.0,
        'emp' => 8453.0,
        'turn_emp' => 92.56,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 38.64,
      ),
      '20-49' => 
      array (
        'ent' => 303.0,
        'emp' => 8835.0,
        'turn_emp' => 104.93,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 41.6,
      ),
      '50-249' => 
      array (
        'ent' => 123.0,
        'emp' => 11732.0,
        'turn_emp' => 88.09,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 36.25,
      ),
      'GE250' => 
      array (
        'ent' => 29.0,
        'emp' => 19006.0,
        'turn_emp' => 61.53,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 35.13,
      ),
    ),
    'M72' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 1531.0,
        'emp' => 13284.0,
        'turn_emp' => 49.59,
        'gor' => 20.59,
        'lc_emp' => 27.22,
        'labpry' => 38.32,
      ),
      '0-9' => 
      array (
        'ent' => 1411.0,
        'emp' => 1958.0,
        'turn_emp' => 37.89,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 21.07,
      ),
      '10-19' => 
      array (
        'ent' => 34.0,
        'emp' => 470.0,
        'turn_emp' => 84.83,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 46.73,
      ),
      '20-49' => 
      array (
        'ent' => 35.0,
        'emp' => 1122.0,
        'turn_emp' => 63.12,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 31.94,
      ),
      '50-249' => 
      array (
        'ent' => 41.0,
        'emp' => 4691.0,
        'turn_emp' => 44.92,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 35.42,
      ),
      'GE250' => 
      array (
        'ent' => 10.0,
        'emp' => 5043.0,
        'turn_emp' => 52.2,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 48.35,
      ),
    ),
    'M73' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 16510.0,
        'emp' => 37017.0,
        'turn_emp' => 113.57,
        'gor' => 14.83,
        'lc_emp' => 15.08,
        'labpry' => 32.36,
      ),
      '0-9' => 
      array (
        'ent' => 16115.0,
        'emp' => 21422.0,
        'turn_emp' => 76.72,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 26.3,
      ),
      '10-19' => 
      array (
        'ent' => 212.0,
        'emp' => 2822.0,
        'turn_emp' => 120.64,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 43.89,
      ),
      '20-49' => 
      array (
        'ent' => 125.0,
        'emp' => 3687.0,
        'turn_emp' => 140.59,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 40.23,
      ),
      '50-249' => 
      array (
        'ent' => 48.0,
        'emp' => 5129.0,
        'turn_emp' => 233.4,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 10.0,
        'emp' => 3957.0,
        'turn_emp' => 127.55,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'M74' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 25586.0,
        'emp' => 36287.0,
        'turn_emp' => 30.24,
        'gor' => 27.61,
        'lc_emp' => 9.04,
        'labpry' => 17.62,
      ),
      '0-9' => 
      array (
        'ent' => 25380.0,
        'emp' => 29355.0,
        'turn_emp' => 21.98,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 13.49,
      ),
      '10-19' => 
      array (
        'ent' => 123.0,
        'emp' => 1663.0,
        'turn_emp' => 125.94,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 62.37,
      ),
      '20-49' => 
      array (
        'ent' => 67.0,
        'emp' => 1908.0,
        'turn_emp' => 79.42,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '50-249' => 
      array (
        'ent' => 14.0,
        'emp' => 1201.0,
        'turn_emp' => 50.32,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 34.88,
      ),
      'GE250' => 
      array (
        'ent' => 2.0,
        'emp' => 2160.0,
        'turn_emp' => 14.08,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'M75' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 3337.0,
        'emp' => 9355.0,
        'turn_emp' => 52.09,
        'gor' => 13.98,
        'lc_emp' => 8.68,
        'labpry' => 16.16,
      ),
      '0-9' => 
      array (
        'ent' => 3241.0,
        'emp' => 7477.0,
        'turn_emp' => 44.52,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 15.09,
      ),
      '10-19' => 
      array (
        'ent' => 63.0,
        'emp' => 818.0,
        'turn_emp' => 81.08,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 21.66,
      ),
      '20-49' => 
      array (
        'ent' => 30.0,
        'emp' => 840.0,
        'turn_emp' => 91.14,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '50-249' => 
      array (
        'ent' => 3.0,
        'emp' => 220.0,
        'turn_emp' => 52.5,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 0.0,
        'emp' => 0.0,
        'turn_emp' => NULL,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'N' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 50688.0,
        'emp' => 352312.0,
        'turn_emp' => 36.78,
        'gor' => 16.22,
        'lc_emp' => 13.62,
        'labpry' => 20.0,
      ),
      '0-9' => 
      array (
        'ent' => 46873.0,
        'emp' => 68648.0,
        'turn_emp' => 40.22,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 18.36,
      ),
      '10-19' => 
      array (
        'ent' => 1663.0,
        'emp' => 22630.0,
        'turn_emp' => 54.74,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 20.93,
      ),
      '20-49' => 
      array (
        'ent' => 1292.0,
        'emp' => 39138.0,
        'turn_emp' => 38.86,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 19.97,
      ),
      '50-249' => 
      array (
        'ent' => 664.0,
        'emp' => 69066.0,
        'turn_emp' => 38.66,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 20.38,
      ),
      'GE250' => 
      array (
        'ent' => 196.0,
        'emp' => 152830.0,
        'turn_emp' => 31.19,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 20.42,
      ),
    ),
    'N77' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 5101.0,
        'emp' => 11735.0,
        'turn_emp' => 150.12,
        'gor' => 41.98,
        'lc_emp' => 15.93,
        'labpry' => 79.4,
      ),
      '0-9' => 
      array (
        'ent' => 4963.0,
        'emp' => 6776.0,
        'turn_emp' => 81.15,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 36.85,
      ),
      '10-19' => 
      array (
        'ent' => 77.0,
        'emp' => 1034.0,
        'turn_emp' => 160.16,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 99.56,
      ),
      '20-49' => 
      array (
        'ent' => 39.0,
        'emp' => 1207.0,
        'turn_emp' => 233.18,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 124.88,
      ),
      '50-249' => 
      array (
        'ent' => 20.0,
        'emp' => 1899.0,
        'turn_emp' => 286.48,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 2.0,
        'emp' => 819.0,
        'turn_emp' => 269.46,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'N78' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 4018.0,
        'emp' => 48897.0,
        'turn_emp' => 28.05,
        'gor' => 7.87,
        'lc_emp' => 16.13,
        'labpry' => 18.87,
      ),
      '0-9' => 
      array (
        'ent' => 3602.0,
        'emp' => 5629.0,
        'turn_emp' => 54.52,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 23.2,
      ),
      '10-19' => 
      array (
        'ent' => 144.0,
        'emp' => 1981.0,
        'turn_emp' => 36.49,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 17.89,
      ),
      '20-49' => 
      array (
        'ent' => 131.0,
        'emp' => 4117.0,
        'turn_emp' => 37.15,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 19.46,
      ),
      '50-249' => 
      array (
        'ent' => 120.0,
        'emp' => 12282.0,
        'turn_emp' => 26.06,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 17.84,
      ),
      'GE250' => 
      array (
        'ent' => 21.0,
        'emp' => 24888.0,
        'turn_emp' => 20.87,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 18.37,
      ),
    ),
    'N79' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 3522.0,
        'emp' => 10210.0,
        'turn_emp' => 158.65,
        'gor' => 8.55,
        'lc_emp' => 13.83,
        'labpry' => 27.79,
      ),
      '0-9' => 
      array (
        'ent' => 3359.0,
        'emp' => 5562.0,
        'turn_emp' => 78.14,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 22.18,
      ),
      '10-19' => 
      array (
        'ent' => 98.0,
        'emp' => 1269.0,
        'turn_emp' => 248.35,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 31.91,
      ),
      '20-49' => 
      array (
        'ent' => 44.0,
        'emp' => 1333.0,
        'turn_emp' => 178.61,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 33.15,
      ),
      '50-249' => 
      array (
        'ent' => 20.0,
        'emp' => 1725.0,
        'turn_emp' => 284.61,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 1.0,
        'emp' => 321.0,
        'turn_emp' => 439.14,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'N80' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 2530.0,
        'emp' => 109378.0,
        'turn_emp' => 17.49,
        'gor' => 8.71,
        'lc_emp' => 10.51,
        'labpry' => 12.32,
      ),
      '0-9' => 
      array (
        'ent' => 1648.0,
        'emp' => 3566.0,
        'turn_emp' => 37.5,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 15.7,
      ),
      '10-19' => 
      array (
        'ent' => 191.0,
        'emp' => 2678.0,
        'turn_emp' => 31.13,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 19.77,
      ),
      '20-49' => 
      array (
        'ent' => 295.0,
        'emp' => 9674.0,
        'turn_emp' => 15.46,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 11.43,
      ),
      '50-249' => 
      array (
        'ent' => 307.0,
        'emp' => 32165.0,
        'turn_emp' => 15.14,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 11.26,
      ),
      'GE250' => 
      array (
        'ent' => 89.0,
        'emp' => 61295.0,
        'turn_emp' => 17.28,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 12.49,
      ),
    ),
    'N81' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 10330.0,
        'emp' => 51527.0,
        'turn_emp' => 28.35,
        'gor' => 17.53,
        'lc_emp' => 10.58,
        'labpry' => 15.89,
      ),
      '0-9' => 
      array (
        'ent' => 9716.0,
        'emp' => 15697.0,
        'turn_emp' => 29.12,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 16.61,
      ),
      '10-19' => 
      array (
        'ent' => 267.0,
        'emp' => 3631.0,
        'turn_emp' => 42.12,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 21.86,
      ),
      '20-49' => 
      array (
        'ent' => 209.0,
        'emp' => 6499.0,
        'turn_emp' => 30.05,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 16.7,
      ),
      '50-249' => 
      array (
        'ent' => 108.0,
        'emp' => 11182.0,
        'turn_emp' => 30.32,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 15.12,
      ),
      'GE250' => 
      array (
        'ent' => 30.0,
        'emp' => 14518.0,
        'turn_emp' => 21.79,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 13.86,
      ),
    ),
    'N82' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 25187.0,
        'emp' => 120565.0,
        'turn_emp' => 40.08,
        'gor' => 14.34,
        'lc_emp' => 16.47,
        'labpry' => 22.74,
      ),
      '0-9' => 
      array (
        'ent' => 23585.0,
        'emp' => 31418.0,
        'turn_emp' => 27.97,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 14.01,
      ),
      '10-19' => 
      array (
        'ent' => 886.0,
        'emp' => 12037.0,
        'turn_emp' => 37.34,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 13.49,
      ),
      '20-49' => 
      array (
        'ent' => 574.0,
        'emp' => 16308.0,
        'turn_emp' => 30.89,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 17.62,
      ),
      '50-249' => 
      array (
        'ent' => 89.0,
        'emp' => 9813.0,
        'turn_emp' => 49.84,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 27.27,
      ),
      'GE250' => 
      array (
        'ent' => 53.0,
        'emp' => 50989.0,
        'turn_emp' => 49.24,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 31.06,
      ),
    ),
    'P' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 29874.0,
        'emp' => 40713.0,
        'turn_emp' => 20.14,
        'gor' => 21.16,
        'lc_emp' => 5.33,
        'labpry' => 9.74,
      ),
      '0-9' => 
      array (
        'ent' => 29632.0,
        'emp' => 36051.0,
        'turn_emp' => 17.56,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 8.58,
      ),
      '10-19' => 
      array (
        'ent' => 169.0,
        'emp' => 2169.0,
        'turn_emp' => 44.82,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 17.86,
      ),
      '20-49' => 
      array (
        'ent' => 65.0,
        'emp' => 1864.0,
        'turn_emp' => 31.69,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 15.47,
      ),
      '50-249' => 
      array (
        'ent' => 8.0,
        'emp' => 629.0,
        'turn_emp' => 48.43,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 31.23,
      ),
      'GE250' => 
      array (
        'ent' => 0.0,
        'emp' => 0.0,
        'turn_emp' => NULL,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'P85' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 29874.0,
        'emp' => 40713.0,
        'turn_emp' => 20.14,
        'gor' => 21.16,
        'lc_emp' => 5.33,
        'labpry' => 9.74,
      ),
      '0-9' => 
      array (
        'ent' => 29632.0,
        'emp' => 36051.0,
        'turn_emp' => 17.56,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 8.58,
      ),
      '10-19' => 
      array (
        'ent' => 169.0,
        'emp' => 2169.0,
        'turn_emp' => 44.82,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 17.86,
      ),
      '20-49' => 
      array (
        'ent' => 65.0,
        'emp' => 1864.0,
        'turn_emp' => 31.69,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 15.47,
      ),
      '50-249' => 
      array (
        'ent' => 8.0,
        'emp' => 629.0,
        'turn_emp' => 48.43,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 31.23,
      ),
      'GE250' => 
      array (
        'ent' => 0.0,
        'emp' => 0.0,
        'turn_emp' => NULL,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'Q' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 30854.0,
        'emp' => 115011.0,
        'turn_emp' => 58.49,
        'gor' => 22.21,
        'lc_emp' => 14.23,
        'labpry' => 27.64,
      ),
      '0-9' => 
      array (
        'ent' => 29415.0,
        'emp' => 51867.0,
        'turn_emp' => 45.41,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 25.72,
      ),
      '10-19' => 
      array (
        'ent' => 848.0,
        'emp' => 11415.0,
        'turn_emp' => 70.35,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 28.36,
      ),
      '20-49' => 
      array (
        'ent' => 414.0,
        'emp' => 12305.0,
        'turn_emp' => 58.07,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 26.06,
      ),
      '50-249' => 
      array (
        'ent' => 144.0,
        'emp' => 13986.0,
        'turn_emp' => 62.77,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 24.57,
      ),
      'GE250' => 
      array (
        'ent' => 33.0,
        'emp' => 25438.0,
        'turn_emp' => 77.7,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 33.65,
      ),
    ),
    'Q86' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 29491.0,
        'emp' => 108596.0,
        'turn_emp' => 60.28,
        'gor' => 22.46,
        'lc_emp' => 14.49,
        'labpry' => 28.46,
      ),
      '0-9' => 
      array (
        'ent' => 28235.0,
        'emp' => 49217.0,
        'turn_emp' => 46.88,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 26.62,
      ),
      '10-19' => 
      array (
        'ent' => 731.0,
        'emp' => 9850.0,
        'turn_emp' => 74.98,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 29.71,
      ),
      '20-49' => 
      array (
        'ent' => 356.0,
        'emp' => 10640.0,
        'turn_emp' => 62.36,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 27.77,
      ),
      '50-249' => 
      array (
        'ent' => 136.0,
        'emp' => 13451.0,
        'turn_emp' => 63.97,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 24.97,
      ),
      'GE250' => 
      array (
        'ent' => 33.0,
        'emp' => 25438.0,
        'turn_emp' => 77.7,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 33.65,
      ),
    ),
    'Q87' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 397.0,
        'emp' => 3807.0,
        'turn_emp' => 31.02,
        'gor' => 11.79,
        'lc_emp' => 11.43,
        'labpry' => 15.39,
      ),
      '0-9' => 
      array (
        'ent' => 259.0,
        'emp' => 1005.0,
        'turn_emp' => 28.55,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 14.9,
      ),
      '10-19' => 
      array (
        'ent' => 87.0,
        'emp' => 1173.0,
        'turn_emp' => 31.75,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 14.85,
      ),
      '20-49' => 
      array (
        'ent' => 46.0,
        'emp' => 1270.0,
        'turn_emp' => 30.53,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '50-249' => 
      array (
        'ent' => 5.0,
        'emp' => 359.0,
        'turn_emp' => 37.35,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 0.0,
        'emp' => 0.0,
        'turn_emp' => NULL,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'Q88' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 966.0,
        'emp' => 2608.0,
        'turn_emp' => 23.97,
        'gor' => 15.4,
        'lc_emp' => 7.46,
        'labpry' => 11.35,
      ),
      '0-9' => 
      array (
        'ent' => 921.0,
        'emp' => 1645.0,
        'turn_emp' => 11.54,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 5.55,
      ),
      '10-19' => 
      array (
        'ent' => 30.0,
        'emp' => 392.0,
        'turn_emp' => 69.59,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 35.1,
      ),
      '20-49' => 
      array (
        'ent' => 12.0,
        'emp' => 395.0,
        'turn_emp' => 31.01,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '50-249' => 
      array (
        'ent' => 3.0,
        'emp' => 176.0,
        'turn_emp' => 22.68,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 0.0,
        'emp' => 0.0,
        'turn_emp' => NULL,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'R' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 29507.0,
        'emp' => 67637.0,
        'turn_emp' => 74.47,
        'gor' => 16.46,
        'lc_emp' => 9.74,
        'labpry' => 22.3,
      ),
      '0-9' => 
      array (
        'ent' => 29119.0,
        'emp' => 35048.0,
        'turn_emp' => 59.66,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 16.6,
      ),
      '10-19' => 
      array (
        'ent' => 183.0,
        'emp' => 2407.0,
        'turn_emp' => 106.59,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 27.49,
      ),
      '20-49' => 
      array (
        'ent' => 95.0,
        'emp' => 2951.0,
        'turn_emp' => 117.51,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 25.67,
      ),
      '50-249' => 
      array (
        'ent' => 89.0,
        'emp' => 9663.0,
        'turn_emp' => 94.24,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 26.18,
      ),
      'GE250' => 
      array (
        'ent' => 21.0,
        'emp' => 17568.0,
        'turn_emp' => 81.49,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 30.26,
      ),
    ),
    'R90' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 12761.0,
        'emp' => 14524.0,
        'turn_emp' => 34.76,
        'gor' => 21.73,
        'lc_emp' => 3.57,
        'labpry' => 11.22,
      ),
      '0-9' => 
      array (
        'ent' => 12725.0,
        'emp' => 13795.0,
        'turn_emp' => 28.47,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 9.64,
      ),
      '10-19' => 
      array (
        'ent' => 25.0,
        'emp' => 333.0,
        'turn_emp' => 144.27,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 38.04,
      ),
      '20-49' => 
      array (
        'ent' => 10.0,
        'emp' => 278.0,
        'turn_emp' => 86.04,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '50-249' => 
      array (
        'ent' => 1.0,
        'emp' => 118.0,
        'turn_emp' => 340.6,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 0.0,
        'emp' => 0.0,
        'turn_emp' => NULL,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'R91' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 414.0,
        'emp' => 2357.0,
        'turn_emp' => 46.32,
        'gor' => 30.58,
        'lc_emp' => 15.22,
        'labpry' => 29.86,
      ),
      '0-9' => 
      array (
        'ent' => 382.0,
        'emp' => 798.0,
        'turn_emp' => 31.02,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 22.22,
      ),
      '10-19' => 
      array (
        'ent' => 18.0,
        'emp' => 223.0,
        'turn_emp' => 28.83,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 17.74,
      ),
      '20-49' => 
      array (
        'ent' => 4.0,
        'emp' => 143.0,
        'turn_emp' => 35.02,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      '50-249' => 
      array (
        'ent' => 9.0,
        'emp' => 734.0,
        'turn_emp' => 63.07,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 37.32,
      ),
      'GE250' => 
      array (
        'ent' => 1.0,
        'emp' => 459.0,
        'turn_emp' => 58.13,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'R92' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 492.0,
        'emp' => 25893.0,
        'turn_emp' => 136.26,
        'gor' => 13.78,
        'lc_emp' => 15.41,
        'labpry' => 34.7,
      ),
      '0-9' => 
      array (
        'ent' => 352.0,
        'emp' => 758.0,
        'turn_emp' => 1610.6,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 301.59,
      ),
      '10-19' => 
      array (
        'ent' => 26.0,
        'emp' => 390.0,
        'turn_emp' => 271.31,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 37.4,
      ),
      '20-49' => 
      array (
        'ent' => 33.0,
        'emp' => 1070.0,
        'turn_emp' => 177.0,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 15.83,
      ),
      '50-249' => 
      array (
        'ent' => 63.0,
        'emp' => 7505.0,
        'turn_emp' => 95.01,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 23.56,
      ),
      'GE250' => 
      array (
        'ent' => 18.0,
        'emp' => 16170.0,
        'turn_emp' => 80.34,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 28.54,
      ),
    ),
    'R93' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 15840.0,
        'emp' => 24863.0,
        'turn_emp' => 35.98,
        'gor' => 22.31,
        'lc_emp' => 6.93,
        'labpry' => 15.14,
      ),
      '0-9' => 
      array (
        'ent' => 15660.0,
        'emp' => 19697.0,
        'turn_emp' => 22.98,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 10.28,
      ),
      '10-19' => 
      array (
        'ent' => 114.0,
        'emp' => 1461.0,
        'turn_emp' => 65.91,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 23.93,
      ),
      '20-49' => 
      array (
        'ent' => 48.0,
        'emp' => 1460.0,
        'turn_emp' => 87.99,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 32.72,
      ),
      '50-249' => 
      array (
        'ent' => 16.0,
        'emp' => 1306.0,
        'turn_emp' => 85.09,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 2.0,
        'emp' => 939.0,
        'turn_emp' => 112.81,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'S95' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 7738.0,
        'emp' => 12895.0,
        'turn_emp' => 44.11,
        'gor' => 12.12,
        'lc_emp' => 7.67,
        'labpry' => 13.24,
      ),
      '0-9' => 
      array (
        'ent' => 7633.0,
        'emp' => 9713.0,
        'turn_emp' => 27.42,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 9.03,
      ),
      '10-19' => 
      array (
        'ent' => 63.0,
        'emp' => 785.0,
        'turn_emp' => 74.02,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 26.45,
      ),
      '20-49' => 
      array (
        'ent' => 32.0,
        'emp' => 875.0,
        'turn_emp' => 159.43,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 31.72,
      ),
      '50-249' => 
      array (
        'ent' => 9.0,
        'emp' => 1202.0,
        'turn_emp' => 79.08,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 1.0,
        'emp' => 320.0,
        'turn_emp' => 30.8,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
    'S96' => 
    array (
      'TOTAL' => 
      array (
        'ent' => 51951.0,
        'emp' => 74485.0,
        'turn_emp' => 11.39,
        'gor' => 10.57,
        'lc_emp' => 4.65,
        'labpry' => 5.98,
      ),
      '0-9' => 
      array (
        'ent' => 51578.0,
        'emp' => 64530.0,
        'turn_emp' => 9.36,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 4.95,
      ),
      '10-19' => 
      array (
        'ent' => 239.0,
        'emp' => 3122.0,
        'turn_emp' => 21.95,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 10.64,
      ),
      '20-49' => 
      array (
        'ent' => 103.0,
        'emp' => 2875.0,
        'turn_emp' => 29.84,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => 13.96,
      ),
      '50-249' => 
      array (
        'ent' => 28.0,
        'emp' => 2767.0,
        'turn_emp' => 18.63,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
      'GE250' => 
      array (
        'ent' => 3.0,
        'emp' => 1191.0,
        'turn_emp' => 32.37,
        'gor' => NULL,
        'lc_emp' => NULL,
        'labpry' => NULL,
      ),
    ),
  ),
);
