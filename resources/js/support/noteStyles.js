/** @typedef {'citrus' | 'fruity' | 'floral' | 'green' | 'aromatic' | 'spicy' | 'woody' | 'amber' | 'musk' | 'gourmand' | 'aquatic' | 'earthy' | 'leather' | 'aldehydic' | 'neutral'} NoteFamily */

/** @type {Record<NoteFamily, { bg: string, text: string, border: string }>} */
export const NOTE_FAMILY_STYLES = {
    citrus: { bg: '#f7f2e6', text: '#8a7340', border: '#e8dcc4' },
    fruity: { bg: '#f9ece8', text: '#9a6058', border: '#edd8d2' },
    floral: { bg: '#f7ebf1', text: '#8d5a70', border: '#e8d0dc' },
    green: { bg: '#eaf2eb', text: '#567a5c', border: '#d2e3d5' },
    aromatic: { bg: '#ebf0ec', text: '#5c6d62', border: '#d5e0d8' },
    spicy: { bg: '#f6ebe3', text: '#946548', border: '#e8d5c6' },
    woody: { bg: '#f1ebe3', text: '#78634a', border: '#ded2c4' },
    amber: { bg: '#f5ede0', text: '#8a7340', border: '#e5d8c2' },
    musk: { bg: '#f0eef3', text: '#74697c', border: '#ded8e6' },
    gourmand: { bg: '#f3ebe5', text: '#7d6354', border: '#e2d3c8' },
    aquatic: { bg: '#e9f1f5', text: '#567888', border: '#cfe0e8' },
    earthy: { bg: '#eeede9', text: '#6f6a62', border: '#dad6ce' },
    leather: { bg: '#ebe8e5', text: '#6b635c', border: '#d8d2ca' },
    aldehydic: { bg: '#f2f3f5', text: '#6d7178', border: '#dfe2e8' },
    neutral: { bg: '#f5f3ef', text: '#6b6560', border: '#e4dfd8' },
};

/** @type {Record<string, NoteFamily>} */
const SLUG_FAMILY = {
    akigalawood: 'woody',
    aldehydes: 'aldehydic',
    almond: 'gourmand',
    amber: 'amber',
    ambergris: 'amber',
    amberwood: 'woody',
    ambrette: 'musk',
    ambroxan: 'amber',
    apple: 'fruity',
    apricot: 'fruity',
    armenian_paper: 'earthy',
    artemisia: 'aromatic',
    bamboo: 'green',
    basil: 'aromatic',
    bay_leaf: 'aromatic',
    bellflower: 'floral',
    benzoin: 'amber',
    bergamot: 'citrus',
    birch: 'woody',
    bitter_almond: 'gourmand',
    black_pepper: 'spicy',
    blackcurrant: 'fruity',
    blood_orange: 'citrus',
    bulgarian_rose: 'floral',
    cacao: 'gourmand',
    calabrian_bergamot: 'citrus',
    calamus: 'green',
    cannabis: 'green',
    caramel: 'gourmand',
    caraway: 'spicy',
    cardamom: 'spicy',
    carrot_seeds: 'earthy',
    cassis: 'fruity',
    cashmere_wood: 'woody',
    cedar: 'woody',
    cherry: 'fruity',
    chestnut: 'gourmand',
    chocolate: 'gourmand',
    cinnamon: 'spicy',
    citrus: 'citrus',
    clary_sage: 'aromatic',
    clove: 'spicy',
    coconut: 'gourmand',
    coffee: 'gourmand',
    cognac: 'gourmand',
    coriander: 'spicy',
    coumarin: 'amber',
    cumin: 'spicy',
    cypress: 'woody',
    cyclamen: 'floral',
    cypriol: 'earthy',
    dried_fruits: 'fruity',
    earthy_notes: 'earthy',
    elemi: 'amber',
    eucalyptus: 'aromatic',
    fig: 'fruity',
    fig_leaf: 'green',
    fig_tree: 'green',
    fir: 'woody',
    flint: 'aquatic',
    frankincense: 'amber',
    freesia: 'floral',
    fruits: 'fruity',
    galbanum: 'green',
    gardenia: 'floral',
    geranium: 'floral',
    ginger: 'spicy',
    grapefruit: 'citrus',
    grass: 'green',
    green_apple: 'fruity',
    green_mango: 'fruity',
    green_notes: 'green',
    guaiac_wood: 'woody',
    hawthorn: 'floral',
    hazelnut: 'gourmand',
    hedione: 'musk',
    heliotrope: 'floral',
    honey: 'gourmand',
    hyacinth: 'floral',
    incense: 'amber',
    iris: 'floral',
    iso_e_super: 'musk',
    jamaican_nesberry: 'fruity',
    jasmine: 'floral',
    jasmine_sambac: 'floral',
    juniper: 'aromatic',
    labdanum: 'amber',
    lavender: 'aromatic',
    leather: 'leather',
    lemon: 'citrus',
    lemon_zest: 'citrus',
    licorice: 'gourmand',
    lilac: 'floral',
    lily_of_the_valley: 'floral',
    lime: 'citrus',
    lotus: 'floral',
    lychee: 'fruity',
    magnolia: 'floral',
    mahogany: 'woody',
    mandarin: 'citrus',
    marine_notes: 'aquatic',
    marshmallow: 'gourmand',
    mate: 'green',
    melon: 'fruity',
    mimosa: 'floral',
    mineral_notes: 'aquatic',
    mint: 'aromatic',
    moss: 'earthy',
    musk: 'musk',
    myrrh: 'amber',
    myrtle: 'aromatic',
    neroli: 'citrus',
    nutmeg: 'spicy',
    oak: 'woody',
    oakmoss: 'earthy',
    olive_blossom: 'floral',
    opoponax: 'amber',
    orange: 'citrus',
    orange_blossom: 'floral',
    oregano: 'aromatic',
    orchid: 'floral',
    orris: 'floral',
    osmanthus: 'floral',
    oud: 'woody',
    papyrus: 'woody',
    parma_violet: 'floral',
    patchouli: 'woody',
    peach: 'fruity',
    pear: 'fruity',
    peony: 'floral',
    pelargonium: 'floral',
    pepper: 'spicy',
    peru_balsam: 'amber',
    petitgrain: 'citrus',
    pimento: 'spicy',
    pine: 'woody',
    pineapple: 'fruity',
    pink_pepper: 'spicy',
    plum: 'fruity',
    pomegranate: 'fruity',
    powder: 'musk',
    praline: 'gourmand',
    quince: 'fruity',
    rangoon_creeper: 'floral',
    raspberry: 'fruity',
    red_algae: 'aquatic',
    red_berries: 'fruity',
    resins: 'amber',
    rhubarb: 'fruity',
    rose: 'floral',
    rosewood: 'woody',
    rosemary: 'aromatic',
    rum: 'gourmand',
    saffron: 'spicy',
    sage: 'aromatic',
    salt: 'aquatic',
    sandalwood: 'woody',
    sea_salt: 'aquatic',
    sicilian_lemon: 'citrus',
    sicilian_orange: 'citrus',
    smoke: 'leather',
    spices: 'spicy',
    star_anise: 'spicy',
    strawberry: 'fruity',
    suede: 'leather',
    sugar_cane: 'gourmand',
    sweet_orange: 'citrus',
    sycamore: 'woody',
    tea: 'green',
    tiare: 'floral',
    tobacco: 'leather',
    tonka_bean: 'amber',
    truffle: 'earthy',
    tuberose: 'floral',
    vanilla: 'gourmand',
    vetiver: 'woody',
    violet: 'floral',
    whiskey: 'gourmand',
    white_musk: 'musk',
    white_rose: 'floral',
    woody_notes: 'woody',
    ylang_ylang: 'floral',
    yuzu: 'citrus',
};

/**
 * @param {string | null | undefined} slug
 * @returns {NoteFamily}
 */
export function resolveNoteFamily(slug) {
    if (! slug) {
        return 'neutral';
    }

    const normalized = String(slug).trim().toLowerCase();

    if (SLUG_FAMILY[normalized]) {
        return SLUG_FAMILY[normalized];
    }

    if (/(?:^|_)(?:wood|cedar|sandal|vetiver|patchouli|oud|pine|fir|cypress|oak|birch|mahogany)(?:_|$)/.test(normalized)) {
        return 'woody';
    }

    if (/(?:^|_)(?:lemon|lime|orange|bergamot|grapefruit|mandarin|citrus|yuzu|petitgrain|neroli)(?:_|$)/.test(normalized)) {
        return 'citrus';
    }

    if (/(?:^|_)(?:rose|jasmine|floral|flower|blossom|violet|iris|lily|peony|orchid|tuberose|ylang)(?:_|$)/.test(normalized)) {
        return 'floral';
    }

    if (/(?:^|_)(?:green|leaf|grass|moss|galbanum|bamboo|fig)(?:_|$)/.test(normalized)) {
        return 'green';
    }

    if (/(?:^|_)(?:pepper|spice|cinnamon|ginger|cardamom|nutmeg|clove|saffron|anise)(?:_|$)/.test(normalized)) {
        return 'spicy';
    }

    if (/(?:^|_)(?:amber|resin|incense|myrrh|benzoin|labdanum|tonka|balsam)(?:_|$)/.test(normalized)) {
        return 'amber';
    }

    if (/(?:^|_)(?:musk|powder|iso_e)(?:_|$)/.test(normalized)) {
        return 'musk';
    }

    if (/(?:^|_)(?:marine|sea|salt|water|aquatic|mineral)(?:_|$)/.test(normalized)) {
        return 'aquatic';
    }

    if (/(?:^|_)(?:vanilla|chocolate|coffee|caramel|honey|praline|almond|gourmand)(?:_|$)/.test(normalized)) {
        return 'gourmand';
    }

    if (/(?:^|_)(?:lavender|sage|mint|rosemary|basil|herb|aromatic|eucalyptus|juniper)(?:_|$)/.test(normalized)) {
        return 'aromatic';
    }

    if (/(?:^|_)(?:apple|berry|fruit|peach|pear|plum|cherry|raspberry|strawberry|pineapple|melon|lychee)(?:_|$)/.test(normalized)) {
        return 'fruity';
    }

    if (/(?:^|_)(?:leather|tobacco|smoke|suede)(?:_|$)/.test(normalized)) {
        return 'leather';
    }

    if (/(?:^|_)(?:earth|soil|truffle|moss)(?:_|$)/.test(normalized)) {
        return 'earthy';
    }

    return 'neutral';
}

/**
 * @param {unknown} value
 * @param {(value: unknown) => string} localize
 * @returns {string}
 */
function readLabel(value, localize) {
    if (value === null || value === undefined) {
        return '';
    }

    if (typeof value === 'string') {
        const trimmed = value.trim();

        if (trimmed.startsWith('{') && trimmed.endsWith('}')) {
            try {
                return readLabel(JSON.parse(trimmed), localize);
            } catch {
                return trimmed;
            }
        }

        return trimmed;
    }

    if (typeof value === 'object') {
        if ('name' in value && value.name !== value) {
            return readLabel(value.name, localize);
        }

        return localize(value);
    }

    return String(value);
}

/**
 * @param {unknown} note
 * @param {(value: unknown) => string} localize
 * @returns {{ slug: string | null, label: string, family: NoteFamily }}
 */
export function normalizeNote(note, localize = (value) => (typeof value === 'string' ? value : '')) {
    if (note === null || note === undefined) {
        return { slug: null, label: '', family: 'neutral' };
    }

    if (typeof note === 'string') {
        const trimmed = note.trim();

        if (trimmed.startsWith('{') && trimmed.endsWith('}')) {
            try {
                return normalizeNote(JSON.parse(trimmed), localize);
            } catch {
                return { slug: null, label: trimmed, family: 'neutral' };
            }
        }

        return { slug: null, label: trimmed, family: 'neutral' };
    }

    if (typeof note === 'object') {
        const slug = typeof note.slug === 'string' && note.slug.trim() !== '' ? note.slug.trim() : null;
        const label = readLabel(note.name ?? note.label ?? note, localize);
        const family = resolveNoteFamily(slug);

        return { slug, label, family };
    }

    return { slug: null, label: String(note), family: 'neutral' };
}

/**
 * @param {unknown} note
 * @param {(value: unknown) => string} [localize]
 * @returns {{ bg: string, text: string, border: string, family: NoteFamily }}
 */
export function getNotePresentation(note, localize) {
    const normalized = normalizeNote(note, localize);
    const palette = NOTE_FAMILY_STYLES[normalized.family] ?? NOTE_FAMILY_STYLES.neutral;

    return {
        ...palette,
        family: normalized.family,
    };
}
