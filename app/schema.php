<?php
// Database tables and the starting content. migrate() is safe to run on every
// request; seed() runs once, when the database file is first created.

declare(strict_types=1);

function migrate(PDO $pdo): void
{
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT NOT NULL DEFAULT '');

    CREATE TABLE IF NOT EXISTS users (
      id INTEGER PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT NOT NULL UNIQUE COLLATE NOCASE,
      password_hash TEXT NOT NULL,
      role TEXT NOT NULL DEFAULT 'editor',
      slug TEXT UNIQUE,
      title TEXT DEFAULT '',
      phone TEXT DEFAULT '',
      whatsapp TEXT DEFAULT '',
      show_on_site INTEGER NOT NULL DEFAULT 0,
      active INTEGER NOT NULL DEFAULT 1,
      created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS properties (
      id INTEGER PRIMARY KEY,
      slug TEXT NOT NULL UNIQUE,
      title TEXT NOT NULL,
      developer TEXT NOT NULL DEFAULT 'MegEstates',
      type TEXT NOT NULL DEFAULT 'plots',
      community TEXT DEFAULT '',
      project_status TEXT NOT NULL DEFAULT 'ongoing',
      published INTEGER NOT NULL DEFAULT 0,
      featured INTEGER NOT NULL DEFAULT 0,
      sort INTEGER NOT NULL DEFAULT 0,
      ref_no TEXT DEFAULT '',
      tagline TEXT DEFAULT '',
      location TEXT DEFAULT '',
      city TEXT DEFAULT '',
      state TEXT DEFAULT 'Andhra Pradesh',
      lat REAL, lng REAL,
      price_from INTEGER, price_to INTEGER,
      price_label TEXT DEFAULT '',
      price_note TEXT DEFAULT '',
      area_min REAL, area_max REAL,
      area_unit TEXT DEFAULT 'sq. yd.',
      units_total INTEGER,
      approvals TEXT DEFAULT '',
      summary TEXT DEFAULT '',
      description TEXT DEFAULT '',
      highlights TEXT DEFAULT '',
      amenities TEXT DEFAULT '',
      attributes TEXT DEFAULT '[]',
      faqs TEXT DEFAULT '[]',
      cover_image TEXT DEFAULT '',
      layout_image TEXT DEFAULT '',
      video_url TEXT DEFAULT '',
      tour_url TEXT DEFAULT '',
      brochure_url TEXT DEFAULT '',
      image_note TEXT DEFAULT '',
      seo_title TEXT DEFAULT '',
      seo_description TEXT DEFAULT '',
      created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS property_images (
      id INTEGER PRIMARY KEY,
      property_id INTEGER NOT NULL REFERENCES properties(id) ON DELETE CASCADE,
      path TEXT NOT NULL,
      caption TEXT DEFAULT '',
      sort INTEGER NOT NULL DEFAULT 0
    );

    CREATE TABLE IF NOT EXISTS property_agents (
      property_id INTEGER NOT NULL REFERENCES properties(id) ON DELETE CASCADE,
      user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
      sort INTEGER NOT NULL DEFAULT 0,
      PRIMARY KEY (property_id, user_id)
    );

    CREATE TABLE IF NOT EXISTS leads (
      id INTEGER PRIMARY KEY,
      property_id INTEGER REFERENCES properties(id) ON DELETE SET NULL,
      agent_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
      name TEXT NOT NULL,
      country_code TEXT DEFAULT '+91',
      phone TEXT NOT NULL,
      email TEXT DEFAULT '',
      interest TEXT DEFAULT '',
      message TEXT DEFAULT '',
      is_nri INTEGER NOT NULL DEFAULT 0,
      form TEXT DEFAULT '',
      page TEXT DEFAULT '',
      utm_source TEXT DEFAULT '', utm_medium TEXT DEFAULT '', utm_campaign TEXT DEFAULT '',
      utm_term TEXT DEFAULT '', utm_content TEXT DEFAULT '',
      gclid TEXT DEFAULT '', fbclid TEXT DEFAULT '', referrer TEXT DEFAULT '',
      status TEXT NOT NULL DEFAULT 'new',
      notes TEXT DEFAULT '',
      ip TEXT DEFAULT '', user_agent TEXT DEFAULT '',
      created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    );
    CREATE INDEX IF NOT EXISTS leads_created ON leads(created_at);

    CREATE TABLE IF NOT EXISTS posts (
      id INTEGER PRIMARY KEY,
      slug TEXT NOT NULL UNIQUE,
      title TEXT NOT NULL,
      excerpt TEXT DEFAULT '',
      body TEXT DEFAULT '',
      cover_image TEXT DEFAULT '',
      keywords TEXT DEFAULT '',
      published INTEGER NOT NULL DEFAULT 0,
      published_at TEXT,
      author_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
      seo_title TEXT DEFAULT '',
      seo_description TEXT DEFAULT '',
      created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS throttle (bucket TEXT, ip TEXT, created_at TEXT);
    SQL);
}

function seed(PDO $pdo): void
{
    $set = $pdo->prepare('INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)');
    foreach ([
        'site_name' => 'MegEstates',
        'tagline' => 'Realty | Construction | Developments',
        'phone' => '', 'whatsapp' => '', 'email' => '', 'office_address' => '',
        'lead_emails' => '', 'mail_from' => '',
        'meta_pixel_id' => '', 'ga4_id' => '', 'google_ads_id' => '', 'google_ads_label' => '',
        'app_secret' => bin2hex(random_bytes(16)),
    ] as $k => $v) $set->execute([$k, $v]);

    $ins = $pdo->prepare('INSERT INTO properties (slug, title, developer, type, community, project_status, published, featured, sort,
        tagline, location, city, lat, lng, price_label, price_note, units_total, approvals, summary, description, highlights, amenities,
        attributes, faqs, cover_image, layout_image, tour_url, image_note, seo_title, seo_description)
        VALUES (:slug, :title, :developer, :type, :community, :project_status, 1, :featured, :sort,
        :tagline, :location, :city, :lat, :lng, :price_label, :price_note, :units_total, :approvals, :summary, :description, :highlights, :amenities,
        :attributes, :faqs, :cover_image, :layout_image, :tour_url, :image_note, :seo_title, :seo_description)');
    $img = $pdo->prepare('INSERT INTO property_images (property_id, path, caption, sort) VALUES (?, ?, ?, ?)');

    $base = [
        'community' => '', 'featured' => 0, 'tagline' => '', 'lat' => null, 'lng' => null, 'price_label' => '', 'price_note' => '',
        'units_total' => null, 'approvals' => '', 'description' => '', 'highlights' => '', 'amenities' => '', 'attributes' => '[]', 'faqs' => '[]',
        'layout_image' => '', 'tour_url' => '', 'image_note' => '', 'seo_title' => '', 'seo_description' => '',
    ];

    // Gayatri Nagar: details read from its VMRDA layout plan
    $ins->execute(array_merge($base, [
        'slug' => 'gayatri-nagar-plots-vizag-vmrda',
        'title' => 'Gayatri Nagar',
        'developer' => 'MegEstates',
        'type' => 'plots', 'community' => 'gated', 'project_status' => 'ongoing', 'featured' => 1, 'sort' => 1,
        'tagline' => 'Residential plots on 12 m roads, with The Lucids Resort at the gate',
        'location' => 'VMRDA region, near Visakhapatnam', 'city' => 'Visakhapatnam',
        'lat' => 18.0137479, 'lng' => 83.3764508,
        'price_label' => 'Price on request',
        'price_note' => 'Plot prices depend on size, facing and position. Ask us for the current price list. Registration and other charges are extra.',
        'units_total' => 102,
        'approvals' => 'VMRDA layout plan (2021)',
        'summary' => 'A plotted layout of 102 residential plots on 12 m internal roads, with two public open spaces and a proposed resort, The Lucids Resort, right at the entrance.',
        'description' => "Gayatri Nagar is a MegEstates plotted venture in the VMRDA region near Visakhapatnam. Every plot is numbered on the layout plan and marked on the ground, and every road inside the layout is 12 m wide.\n\nA new entrance arch and a compound wall around the whole venture are planned, with construction starting soon.\n\nThe south-west open space is proposed as **The Lucids Resort**: a clubhouse, swimming pool, box cricket, a badminton court and a party garden, a short walk from every plot. The resort and its amenities are subject to approval.",
        'highlights' => "102 residential plots, each numbered on the layout plan\n12 m wide internal roads throughout\nTwo public open spaces\nEntrance arch and compound wall planned\nThe Lucids Resort proposed at the gate\nLayout plan shared before you visit",
        'amenities' => "Clubhouse (proposed)\nSwimming pool (proposed)\nBox cricket (proposed)\nBadminton court (proposed)\nParty garden (proposed)\n12 m internal roads\nTwo public open spaces\nCompound wall and entrance arch (planned)",
        'attributes' => json_encode([
            ['label' => 'Residential plots', 'value' => '102'],
            ['label' => 'Amenity plots', 'value' => '13'],
            ['label' => 'Internal roads', 'value' => '12 m wide'],
            ['label' => 'Public open spaces', 'value' => '2,278.57 and 2,166.36 sq. m'],
            ['label' => 'Layout', 'value' => 'VMRDA layout plan, 2021'],
            ['label' => 'Entrance', 'value' => 'Arch and compound wall, planned'],
        ]),
        'faqs' => json_encode([
            ['q' => 'Where is Gayatri Nagar?', 'a' => 'In the VMRDA region near Visakhapatnam, Andhra Pradesh. The map on this page shows the exact site, and we can share directions on WhatsApp.'],
            ['q' => 'What is The Lucids Resort?', 'a' => 'The proposed resort inside Gayatri Nagar, in the south-west open space next to the entrance: a clubhouse, pool, box cricket, badminton court and party garden. It is subject to approval.'],
            ['q' => 'Can I see the layout plan before visiting?', 'a' => 'Yes. Send an enquiry and we will share the layout plan and the list of open plots.'],
            ['q' => 'I live abroad. Can I still buy a plot?', 'a' => 'NRIs can generally buy residential plots in India (agricultural land is restricted). We can walk you through the venture on a video call and share every document over WhatsApp or email. Please confirm your own case with a tax or legal adviser.'],
        ]),
        'cover_image' => 'uploads/seed/gn-aerial-day',
        'layout_image' => 'uploads/seed/gn-layout-plan.png',
        'tour_url' => 'experience.html',
        'image_note' => "Images are artist's impressions of the proposed development. Resort and amenities are subject to approval.",
        'seo_title' => 'Gayatri Nagar Plots near Visakhapatnam | VMRDA Layout | MegEstates',
        'seo_description' => '102 residential plots on 12 m roads in the VMRDA region near Visakhapatnam, with The Lucids Resort proposed at the gate. Get the price list and layout plan.',
    ]));
    $gn = (int) $pdo->lastInsertId();
    foreach ([
        ['gn-aerial-day', 'The layout by day'], ['gn-aerial-dusk', 'The venture at dusk'], ['gn-clubhouse', 'Clubhouse (proposed)'],
        ['gn-pool-dusk', 'Pool (proposed)'], ['gn-aerial-amenities', 'The Lucids Resort from above (proposed)'], ['gn-street', 'Main road'],
        ['gn-party-garden', 'Party garden (proposed)'], ['gn-box-cricket', 'Box cricket (proposed)'], ['gn-badminton', 'Badminton court (proposed)'],
    ] as $i => [$file, $cap]) $img->execute([$gn, "uploads/seed/$file", $cap, $i]);

    // Hasini Infra projects, handled by the MegEstates team
    $hasini = [
        ['platinum-county-apartments-guntur', 'Platinum County', 'ongoing', 'Amaravati Road, Guntur', 'Guntur', 'platinum-county'],
        ['royal-castle-apartments-bhimavaram', 'Royal Castle', 'ongoing', 'Bhimavaram', 'Bhimavaram', 'royal-castle'],
        ['pcr-pride-apartments-bhimavaram', 'PCR Pride', 'ongoing', 'Bhimavaram', 'Bhimavaram', 'pcr-pride'],
        ['vibhav-towers-apartments-kakinada', 'Vibhav Towers', 'completed', 'Kakinada', 'Kakinada', 'vibhav-towers'],
        ['madhu-kranthi-apartments', 'Madhu Kranthi', 'completed', 'Andhra Pradesh', '', 'madhu-kranthi'],
        ['sai-lakshmi-apartments', 'Sai Lakshmi', 'completed', 'Andhra Pradesh', '', 'sai-lakshmi'],
    ];
    foreach ($hasini as $i => [$slug, $title, $status, $loc, $city, $file]) {
        $done = $status === 'completed';
        $ins->execute(array_merge($base, [
            'slug' => $slug, 'title' => $title, 'developer' => 'Hasini Infra', 'type' => 'apartments', 'project_status' => $status,
            'featured' => $done ? 0 : 1, 'sort' => 10 + $i, 'location' => $loc, 'city' => $city,
            'price_label' => $done ? 'Completed project' : 'Price on request',
            'summary' => $done
                ? "An apartment project by Hasini Infra in $loc, completed and handled by the MegEstates team."
                : "An apartment project by Hasini Infra in $loc, handled by the MegEstates team. Ask us for floor plans, prices and availability.",
            'cover_image' => "uploads/seed/hasini-$file",
            'image_note' => 'Images are conceptual presentations by Hasini Infra.',
            'seo_title' => "$title Apartments, $loc | Hasini Infra | MegEstates",
            'seo_description' => "$title by Hasini Infra in $loc. " . ($done ? 'A completed apartment project.' : 'Get floor plans, prices and availability from the MegEstates team.'),
        ]));
        $img->execute([(int) $pdo->lastInsertId(), "uploads/seed/hasini-$file", $title, 0]);
    }

    // Starter articles, saved as drafts for the team to review before publishing
    $post = $pdo->prepare('INSERT INTO posts (slug, title, excerpt, body, cover_image, keywords, published, seo_title, seo_description) VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?)');
    $post->execute([
        'documents-to-check-before-buying-a-plot-in-andhra-pradesh',
        'Documents to check before buying a plot in Andhra Pradesh',
        'A plain checklist of the papers to ask for before you pay a token amount on any plot.',
        "Buying a plot is simple when the paperwork is clear. Before you pay any token amount, ask the seller for these documents and read them yourself.\n\n## 1. The approved layout plan\n\nThe layout plan shows every plot number, road width and open space. Check that the plot you are offered appears on it with the same number and size, and that the plan was issued by the planning authority for that area (for example VMRDA around Visakhapatnam).\n\n## 2. Title documents\n\nAsk for the sale deed that shows who owns the land today, and the earlier deeds that show how it came to them. The names should connect without gaps.\n\n## 3. Encumbrance certificate\n\nAn encumbrance certificate (EC) lists the registered transactions on a property, such as sales and mortgages. Ask for one covering many years, and check that the plot is free of loans.\n\n## 4. Plot measurements on the ground\n\nVisit the site and see the plot marked out. Compare the boundary stones and road widths with the layout plan.\n\n## 5. Tax and charge receipts\n\nAsk for recent property tax receipts and any development charge receipts.\n\n## Before you sign\n\nHave a lawyer you trust read the documents. A good developer will share all of them before you pay.\n\n*This article is general information, not legal advice.*",
        'uploads/seed/gn-layout-plan.png',
        'plot buying checklist, documents to buy plot in andhra pradesh, vmrda approved plots, encumbrance certificate',
        'Documents to Check Before Buying a Plot in Andhra Pradesh | MegEstates',
        'Layout plan, title deeds, encumbrance certificate and more: the papers to check before you pay a token amount on a plot in Andhra Pradesh.',
    ]);
    $post->execute([
        'how-nris-can-buy-a-plot-in-visakhapatnam',
        'How NRIs can buy a plot in Visakhapatnam without flying down',
        'Video walkthroughs, shared documents and a power of attorney: how buying from abroad usually works.',
        "Many of our buyers live outside India. Here is how buying a plot from abroad usually works.\n\n## What NRIs can buy\n\nUnder India's foreign exchange rules, NRIs can generally buy residential and commercial property, including residential plots. Agricultural land, plantations and farmhouses are restricted. Check your own case with an adviser.\n\n## See the plot without travelling\n\nAsk for a live video walkthrough of the venture. You can see the roads, the plot markings and the surroundings, and ask questions as you go.\n\n## Review documents remotely\n\nAsk for the layout plan, title documents and encumbrance certificate as PDFs, and have a lawyer in India review them.\n\n## Paying\n\nPayments for property in India are usually made from an NRE or NRO account in rupees, through normal banking channels.\n\n## Registration\n\nIf you cannot travel for registration, a family member or someone you trust can register on your behalf with a power of attorney that you sign abroad and attest at the Indian embassy or consulate.\n\n## Talk to us\n\nTell us your budget and the plot size you have in mind, and we will arrange a video walkthrough at a time that suits your time zone.\n\n*This article is general information, not legal or tax advice.*",
        'uploads/seed/gn-aerial-dusk',
        'nri plot purchase india, nri buy plot visakhapatnam, plots in vizag for nri, buy land in india from abroad',
        'How NRIs Can Buy a Plot in Visakhapatnam | MegEstates',
        'What NRIs can buy, how to see the plot on video, review documents remotely and register with a power of attorney.',
    ]);
    $post->execute([
        'open-plots-vs-apartments-which-is-right-for-you',
        'Open plot or apartment: which suits you?',
        'Freedom to build later, or a home ready to move into: how to choose between the two.',
        "Both are good ways to own property. The right one depends on when you want to live in it and how much control you want.\n\n## Choose a plot if\n\n- you want to build your own home, to your own design, later\n- you prefer land that you can hold for the long term\n- you want lower maintenance costs while you wait\n\n## Choose an apartment if\n\n- you want to move in soon\n- you prefer shared security, lifts and common amenities\n- you would rather not manage construction yourself\n\n## In a gated plotted layout\n\nA gated layout with a compound wall, wide internal roads and shared amenities gives you some of the comfort of a community while keeping the freedom of your own plot.\n\nTell us what you are looking for and we will suggest options from our ventures.",
        'uploads/seed/gn-street',
        'plot vs apartment, open plots vizag, gated community plots, apartments in andhra pradesh',
        'Open Plot or Apartment: Which Suits You? | MegEstates',
        'Plots give you freedom to build later; apartments are ready to live in. How to choose, and what a gated plotted layout adds.',
    ]);
}
