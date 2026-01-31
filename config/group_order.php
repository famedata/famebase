<?php
/**
 * modules/famebase/config/group_order.php
 * Logic for ordering and semantic grouping of properties.
 */

// 1. PERSON SCHEMA (Optimized for Biography & Identity)
const PERSON_PROPERTY_CATEGORIES = [
    'Identity' => [
        2,  // P2: instance of
        12, // P12: gender
        17, // P17: alternative name / alias
        6,  // P6: nationality
        48  // P48: famedata username
    ],
    'Timeline' => [
        1,  // P1: date of birth
        4,  // P4: birth place
        56, // P56: date of death (Added)
        57  // P57: place of death (Added)
    ],
    'Lineage' => [
        31, // P31: father
        32, // P32: mother
        33, // P33: sibling
        34, // P34: spouse
        35  // P35: children
    ],
    'Career & Education' => [
        5,  // P5: occupation
        7,  // P7: alumni of / educated at
        51, // P51: academic degree
        18, // P18: works for / employer
        28  // P28: founder of
    ],
    'Digital Presence' => [
        14, // P14: official website
        8,  // P8: facebook username
        9,  // P9: instagram username
        10, // P10: twitter username
        24, // P24: youtube channel
        11  // P11: LinkedIn profile
    ],
    'Global Identifiers' => [
        15, // P15: IMDB ID
        20, // P20: Crunchbase ID
        21, // P21: Google Knowledge Graph ID
        42, // P42: ISNI
        43, // P43: VIAF ID
        41, // P41: MuckRack ID
        36, // P36: Exact Match (Wikidata/DBpedia)
        25  // P25: Described at URL
    ]
];

// 2. ORGANIZATION SCHEMA (Optimized for Corporate/Entity Data)
const ORGANIZATION_PROPERTY_CATEGORIES = [
    'Entity Profile' => [
        2,  // P2: instance of
        25, // P25: founded date
        30, // P30: headquarters location
        35  // P35: industry
    ],
    'Governance' => [
        28, // P28: founded by
        52, // P52: CEO / Leadership (Added)
        53  // P53: parent organization (Added)
    ],
    'Web & Social' => [
        40, // P40: official website
        41, // P41: twitter account
        42, // P42: linkedin page
        43, // P43: facebook page
        44  // P44: instagram handle
    ],
    'Repository Links' => [
        36, // P36: exact match
        21, // P21: Google Knowledge Graph ID
        20  // P20: Crunchbase ID
    ]
];