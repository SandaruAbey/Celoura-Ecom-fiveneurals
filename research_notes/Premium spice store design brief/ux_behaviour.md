# Shopping behaviour and UX evidence for a premium cross-border food and spice store

How to read these notes. Research current to 5 November 2026. Each finding has a year and a strength rating: **Strong** (randomised test, large field data, or a formal standard), **Moderate** (large survey, repeated usability research, peer-reviewed lab work), **Weak** (single case, small sample, opinion, or old data). **[Vendor]** means the source sells something related to the finding. **[Excerpt]** means I saw only a search excerpt or summary and could not open the source, so check it before quoting. Everything else was opened and read.

## Why do shoppers abandon carts and leave stores?

### Takeaway
Extra costs are the clear top fixable reason, followed by slow delivery, doubts about card safety and forced accounts. However, 42% of shoppers in the same survey were only browsing, so the often-quoted 70% abandonment figure greatly overstates what design can recover.

### Cited Findings
- Average cart abandonment is 70.22%, the unweighted mean of 50 studies published 2006-2025 (range 55%-84%). Page updated 28 Oct 2026. Moderate: it mixes old and new studies of differing quality. [Vendor: Baymard sells this research] — [Baymard](https://baymard.com/lists/cart-abandonment-rate)
- Reasons given by US shoppers: just browsing or not ready 42% (listed separately). Then extra costs too high 40%, delivery too slow 20%, did not trust the site with card details 19%, wanted an account created 18%, checkout too long or complicated 17%, site errors or crashes 17%, returns policy 13%, could not see total cost up front 12%, card declined 10%, too few payment methods 9%. Moderate: self-reported and US only, not Australian. — [Baymard](https://baymard.com/lists/cart-abandonment-rate)
- The abandonment figures come from a survey of over 1,000 shoppers. Baymard covers US and European sites and plans to publish retested checkout research in Q2 2027. — [Baymard Checkout UX 2026](https://baymard.com/research-articles/current-state-of-checkout-ux)
- Baymard estimates checkout fixes could raise conversion by up to 35.26% for the average large site. Weak as a forecast: it is the vendor's own estimate for large sites, not a measured result, and should not be used as an expected gain for a new small store. — [Baymard](https://baymard.com/lists/cart-abandonment-rate)
- An ideal checkout can have 12-14 form elements (7-8 fields); the average US checkout shows 23.48 elements (14.88 fields). Moderate (benchmark, 2026). — [Baymard](https://baymard.com/lists/cart-abandonment-rate)
- 56% of sites do not save account creation for the confirmation step. In testing, offering an account after checkout worked better than at the start or during checkout, and repeated invitations felt "pushy". Moderate (2026). — [Baymard Checkout UX 2026](https://baymard.com/research-articles/current-state-of-checkout-ux)
- 48% of sites show a delivery speed rather than a delivery date, which makes users work out the arrival date. A related Baymard article says 41%, so the two figures conflict. Moderate on direction (2026). — [Baymard Checkout UX 2026](https://baymard.com/research-articles/current-state-of-checkout-ux)
- Users judge payment security largely by "gut feeling" and how secure the page looks, not actual encryption. Badges, reassuring wording and a sturdy-looking card section feel safer. Moderate, undated in what I saw. [Excerpt] — [Baymard](https://baymard.com/research-articles/perceived-security-of-payment-form)
- Seal survey: 2,510 US adults, Jan 2013. Norton about 36%, McAfee about 23%; 49% had no preference. Weak and old (Baymard itself flags the age, and notes that Norton's parent was a client but not involved). A Feb 2022 follow-up exists that I did not read. — [Baymard](https://baymard.com/research-articles/site-seal-trust)
- **Against common advice:** in a randomised StubHub field experiment (2015), shoppers shown fees only at checkout spent almost 21% more and had a 14.1% higher transaction rate than those shown all-in prices. Fees were about 15% of ticket price. Strong design, but a single market (event tickets), and one co-author disclosed a relevant financial relationship. Published in Marketing Science in 2021 per search results; figures here are from the 2018 working paper. — [Blake et al., NBER](https://www.nber.org/papers/w25186.pdf)
- 73% of Australian consumers wait for sales events and 81% shop around for the best deals. Moderate (Australia Post survey, 2025). [Vendor: delivery business] — [Australia Post eCommerce Report 2026](https://stest.npe.auspost.com.au/content/dam/ecommerce-report/australia-post-ecommerce-report-2026.pdf)

### Inferences
- Showing all costs early is not proven to raise conversion by itself. The StubHub result suggests it can lower short-term sales. The case for it here rests on trust, avoiding duty surprises on delivery, and law (covered by another researcher), not on a promised conversion lift.
- Three cheap fixes follow from the data: a delivery date range instead of "7-14 business days", guest checkout first, and account creation offered only on the confirmation page.
- Do not plan on recovering "70%". The realistic target is the portion with fixable reasons.

### Gaps
- No Australian equivalent of Baymard's reasons list was found.
- The Baymard page summary did not state the survey year or confirm the base for each percentage. Older blogs may quote different percentages, so cite the current page only.
- [One blog](https://www.woosmap.com/blog/checkout-conversion-rate-benchmarks) gives 80% mobile and 66% desktop abandonment, and a search summary attributed this to Baymard. I could not confirm it on Baymard's site, so it should not be used.

## What worries cross-border shoppers, and what reduces the worry?

### Takeaway
Delivery time, returns and customs charges come up repeatedly, with currency and language lower. Nearly all of the data comes from logistics companies, so the pattern is more reliable than any single number. I found no evidence comparing an overseas phone number with local support.

### Cited Findings
- UK shoppers, March 2026: long delivery times 69%, difficult returns 53%, customs fees or import taxes 51%, currency issues 19%, language 13%. Irregular cross-border shoppers worry more about returns (63%) than frequent ones (46%). Moderate-weak: sample size not stated, UK only. [Vendor] — [Whistl](https://www.whistl.co.uk/insights/beyond-uk-attitudes-cross-border-ecommerce)
- North America, April 2026, 2,000 consumers: 43% deterred by hidden duties and taxes; 69% more likely to complete a purchase if they are prepaid at checkout. Moderate-weak: stated intent, not behaviour. [Vendor: Landmark Global] [Excerpt: the pages returned 403] — [Business Wire](https://www.businesswire.com/news/home/20260527859948/en/); [Supply Chain 24/7](https://www.supplychain247.com/article/cross-border-ecommerce-hidden-fees-shopping-survey/risk_management)
- 2026, 29 countries: 70% of shoppers buy from retailers outside their home country; DHL recommends local currency and clear delivery and returns terms. [Vendor] [Excerpt: page timed out] — [DHL](https://www.dhl.com/global-en/microsites/ec/ecommerce-insights/insights/e-commerce-logistics/cross-border-trends.html)
- 2025: 41% wanted prices in local currency; fees, time and trust were the top deterrents. [Vendor] [Excerpt] — [fulfilmentcrowd](https://www.fulfilmentcrowd.com/hubfs/fulfilmentcrowd-cross-border-survey2025.pdf)
- **Against the pattern:** a January 2026 survey by a Japanese cross-border seller reports that product appeal and exclusivity can outweigh duty concerns. Weak: anime and Japan-exclusive goods. [Vendor] [Excerpt] — [BEENOS](https://beenos.com/en/en/news-center/press-release/20260324_bns_pr/)
- Australia: 70% say poor delivery communication at checkout makes them less likely to complete a purchase. Moderate (Omnibus survey, Nov 2025). [Vendor] — [Australia Post 2026](https://stest.npe.auspost.com.au/content/dam/ecommerce-report/australia-post-ecommerce-report-2026.pdf)
- **Certainty beats speed for older Australians.** Preference for certainty over speed, 2025: Gen Z 51%, Millennials 54%, Gen X 70%, Baby Boomers 87%, Builders 90%. Moderate. [Vendor] — [Australia Post 2026](https://stest.npe.auspost.com.au/content/dam/ecommerce-report/australia-post-ecommerce-report-2026.pdf)
- Only 26% expect same-day or next-day delivery, and that is for time-sensitive orders or special occasions. 43% would pay extra for it, rising to 59% of Gen Z and Millennials. Three in four want delivery notifications from the carrier; 49% say updates from several sources feel cluttered. Moderate (2025). [Vendor] — [Australia Post 2026](https://stest.npe.auspost.com.au/content/dam/ecommerce-report/australia-post-ecommerce-report-2026.pdf)
- Almost half of surveyed Australian shoppers "always" or "often" consider global marketplaces (Deloitte 2025, as cited by Australia Post), so buying from overseas is familiar, though usually through a known platform. Moderate. — [Australia Post 2026](https://stest.npe.auspost.com.au/content/dam/ecommerce-report/australia-post-ecommerce-report-2026.pdf)
- **Phone number evidence, general only:** Stanford's 2002 guidelines (over 4,500 people across three years of research) say to show a real organisation and make contact easy. Weak for this question: old, and not about stores. — [Stanford](https://credibility.stanford.edu/guidelines)
- Australian consumer guidance on fake stores tells people to check for a company name, an email address that carries the store's name, professional terms and privacy pages, and a domain that is not very recently registered. It does not mention phone numbers, physical addresses or ABNs. A padlock only means the connection is encrypted. (Updated May 2024; read the first 100,000 of 158,748 characters of the page.) — [CHOICE](https://www.choice.com.au/shopping/online-shopping/buying-online/articles/how-to-spot-a-fake-fraudulent-or-scam-website)
- "Ghost stores" are run by scammers overseas with "zero local connection", luring shoppers with a "charming local boutique". Shoppers are told to check domain spelling and verify the ABN through ABN Lookup, since "Legit Australian businesses have an Australian Business Number" (June 2025). — [The Post SA](https://thepostsa.au/in-the-media/2025/06/25/ghost-stores-the-eofy-scam-catching-us-out/)
- Scammers often use Australian city names in their brand or domain to appear local, and "Not having an ABN is particularly telling for Australian businesses" (July 2025). A comparison site's guidance, not a regulator's. [Vendor] — [Compare Club](https://compareclub.com.au/expert-analysis/savings-and-super/online-ghost-stores-what-s-lurking-behind-the-screen/)
- NAB warns that with overseas stores "there's no guarantee you'll get your money back if it turns out to be a scam", and suggests sticking with a known retailer if a store cannot be verified. — [NAB](https://www.nab.com.au/shoppingscams)

### Inferences
- Delivery is a point where a cross-border store can compete on certainty even though it cannot win on speed: a realistic date range, named carrier, tracking from the carrier, and a stated plan for a lost or spoiled parcel.
- Looking falsely local is risky because posing as local is the known scam pattern. Being plainly overseas, with a named business, a real address and a reachable person, fits the checks Australians are told to run. This is my reasoning, not a tested result.
- ABN checks are a specific trap: Australian shoppers are being taught to look for one, and an overseas seller may not have it. Stating openly where the business is registered, with its registration number, may head off that doubt. Untested.
- An overseas number probably does not need hiding, but calling it is costly and awkward for customers, so a chat or email route with a stated reply time, alongside the number, seems sensible. No study tests this.
- For food, the returns worry likely differs: people rarely return food, so a "damaged or wrong item" promise may matter more than a general returns policy. Untested.

### Gaps
- No controlled study or reliable survey was found on overseas phone versus local number or support. This rests on only two targeted searches, so read it as "not found", not "does not exist".
- No Australian-specific survey of cross-border buying worries was found. The Australia Post report's extracted text has almost nothing on it.
- No independent experiment measuring the sales effect of local currency display was found; the evidence is stated preference from vendors.
- Food-specific worries, including customs or biosecurity seizure, were not found in shopper research. The legal side sits with another researcher.
- A search summary gave Stanford-Makovsky (2002) believability scores for a contact phone number (1.56) and physical address (1.67) on a -3 to +3 scale. I could not locate these in a page I opened, so they are unverified and should not be quoted without checking the original report.
- A search summary also said fake stores use .com.au domains and stolen ABNs. I could not trace this to a page I opened, so it is left out of the findings.

## Hero carousels and sliders versus a single hero

### Takeaway
The advice against carousels is reasonable, but the evidence is weaker and older than its reputation. It is mostly expert judgement, a one-user case and one university's 2013 click data. I found no controlled test of the effect on sales. The most solid points are that motion needs a pause control and that many visitors see only the first slide.

### Cited Findings
- NN/g's well-known article on auto-forwarding (Jan 2013) is based on **one observed user**, as the article itself makes clear. She missed a £100 offer that was visible about 20% of the time in a 5-second rotation, and concluded there was no deal. Auto-rotation also made the panel look like an advert. Weak (single case, old), though vivid. — [NN/g](https://www.nngroup.com/articles/auto-forwarding/)
- NN/g's guidance (2013, last reviewed 7 Aug 2026): carousels are acceptable with 5 or fewer frames, visible position and controls, and timing that lets most people read. On mobile, do not auto-forward. Dots are a weak cue and controls can be hidden by tab bars. Users often scroll past, so some see only the first frame or none. Key content must also appear elsewhere. A single strong static image is the suggested alternative. Moderate-weak: expert guidance without sample or methods stated, and it does **not** ban carousels. — [NN/g](https://www.nngroup.com/articles/designing-effective-carousels/)
- University of Notre Dame data (Oct 2012-Jan 2013): main site about 1% of visitors clicked, 84% of clicks on the first slide; three other non-rotating sites 1.7%-2.3%, first slide 48%-62%. Weak: one university, not a store, clicks rather than sales, and old. — [Erik Runyon](https://erikrunyon.com/2013/01/carousel-stats/)
- **Against common advice:** in that same data, the one auto-forwarding site had the highest engagement, 8.8%, with clicks spread more evenly (40% first slide, 18% second, 11% last). It is one site, so this does not show auto-forwarding works, but the dataset usually cited against carousels does not clearly show that rotation lowers clicks. — [Erik Runyon](https://erikrunyon.com/2013/01/carousel-stats/)
- WCAG 2.2 SC 2.2.2 (Level A): moving content that starts automatically, lasts over 5 seconds and sits alongside other content must have a way to pause, stop or hide it. Strong (formal standard, though it is not sales evidence). — [W3C](https://www.w3.org/WAI/WCAG22/Understanding/pause-stop-hide.html)
- NN/g's homepage principles (2024) list minimal motion and say the logo, tagline and headline should be visible without animation. Moderate-weak (expert guidance). — [NN/g](https://www.nngroup.com/articles/homepage-design-principles/)

### Inferences
- Since the layout stays, treat the carousel as a single hero that happens to have more slides: the first slide carries the store's full message, and nothing essential appears only on later slides.
- Small changes supported by the above: no auto-rotation on phones, a visible pause if it rotates elsewhere, 5 slides at most (the Notre Dame author suggests three or four), and a partial next image rather than relying on dots.
- A carousel is a moderate-risk element rather than a proven sales problem, so removing it is not urgent if the first slide is strong. If traffic allows, the store's own data can settle it.

### Gaps
- I did not find any controlled test of carousel versus static hero measuring revenue on a store from a credible, independent source. Vendor-blog figures (for example "2% versus 40%") have no stated method and were left out.
- I could not retrieve Baymard's carousel-specific findings; they may be behind its paywall.

## Product page evidence for food: what matters most?

### Takeaway
Direct evidence exists for pack-size clarity, unit price and how simple packaging and origin affect value. I found no good evidence for spice-specific questions such as shelf life, usage ideas or subscriptions, so those remain sensible judgement rather than proven drivers.

### Cited Findings
- 42% of users try to gauge a product's size from its images, and users drew wrong conclusions when scale was hard to judge. 28% of sites have no in-scale image. Baymard suggests a known-size object or a real-use setting. Moderate, but the research is about general products, not food; I did not confirm the date. [Excerpt] — [Baymard](https://baymard.com/research-articles/in-scale-product-images)
- 86% of sites fail to give a price per unit for multi-quantity items. Participants worked out unit prices by hand (including price per ounce for olive oil), compared only a handful of products because of the effort, and sometimes miscalculated and left suitable products. Baymard recommends showing total price most prominently with unit price smaller beside it, for example "€6.40 / kg". Moderate (2023, no participant count stated). — [Baymard](https://baymard.com/blog/price-per-unit)
- Bulk packs can look expensive while being better value, which breaks price sorting. Moderate (2023). [Excerpt] — [Baymard](https://baymard.com/research-articles/price-per-unit)
- The UK regulator's concern about grocery unit pricing asks for the unit price to be clear next to the selling price, online too. Regulatory view, not a sales result. [Excerpt] — [UK government](https://assets.publishing.service.gov.uk/government/uploads/system/uploads/attachment_data/file/1172288/Open_Letter_to_grocery_retailers_on_the_use_of_unit_pricing.pdf)
- Baymard's 2026 grocery study: 70 moderated sessions on 8 US mainstream grocers, 670+ issues. Reorder details: a "Buy again" row needed scrolling and swiping to find an item, and a participant rejected order history because large orders are hard to scan. Moderate for grocery, but weak fit for a small specialist store. The free article has no percentages and does not cover product page information. — [Baymard](https://baymard.com/research-articles/online-grocery-ecommerce-ux-2026)
- **Simple packaging raises willingness to pay** through perceived purity. Field data on supermarket packs (N = 1,353) plus six preregistered studies (Journal of Marketing, 2024). The effect holds for health goals but not when shoppers want to indulge, and store brands do not gain it. Strong for packaging; applying it to web pages is my extension. [Excerpt] — [Ton, Smith & Sevilla](https://experts.illinois.edu/en/publications/symbolically-simple-how-simple-packaging-design-influences-willin/); [AMA](https://www.ama.org/2023/09/26/when-less-is-more-the-power-of-simple-packaging-for-consumable-products/)
- **Origin labels earn premiums.** A 2013 meta-analysis of food studies found the highest percentage premiums on products with short supply chains and low added value, such as agricultural commodities, and larger premiums for stricter certification (PDO over PGI). Strong as a meta-analysis, but it concerns formal geographic certification, not a casual "from Sri Lanka" claim, and premiums may partly reflect higher costs. [Excerpt] — [Deselnicu et al.](https://ageconsearch.umn.edu/record/158285/files/JARE_Aug2013__5_Deselnicu_p204.pdf)
- Reviews matter more on higher-priced options within a category (regular versus organic cereal). Moderate (2017). — [Spiegel Research Center](https://www.xait.com/hubfs/Spiegel_Online-Review_eBook_Jun2017_FINAL.pdf)
- Quantity controls: 95% of sites do not use buttons, or buttons plus a text field, for quantity updates; phone users suffer most. Moderate (2026, checkout context). — [Baymard Checkout UX 2026](https://baymard.com/research-articles/current-state-of-checkout-ux)

### Inferences
- A suggested priority for content work, by strength of support: (1) weight on every card and in the product title, with a clear price per 100 g; (2) one in-scale photo per pack, such as pack in hand or beside a spoon; (3) short ingredient list and specific origin; (4) reviews. Shelf life, usage ideas, and reorder come next based on judgement alone.
- Spices are small items sold by weight, so shoppers likely struggle to judge how long 50 g lasts. A plain usage cue ("about 25 teaspoons", where accurate) directly addresses this but has not been tested.
- A short ingredient list ("100% cinnamon, nothing added") fits the purity finding. Where the shopper's goal is indulgence (gift boxes, rich blends), richer design may suit better. Both are extensions from packaging research.
- Specific, checkable origin claims should beat general ones, based on the premium for stricter certification. This is extrapolated.

### Gaps
- No evidence found on the sales effect of shelf-life display, usage ideas, recipes or subscriptions for specialty food. A founder quote in the Australia Post report supports "education through content" but is only anecdote.
- Baymard's 400+ grocery guidelines are paywalled, so detail on ingredients, nutrition and weight display was not visible.
- No study was found on how shoppers specifically judge spice or small-pack food quantities online.

## Reviews: importance, and honest options for a new store

### Takeaway
Reviews appear to matter a great deal, most of all the first few, and a page of perfect scores can do worse than a slightly lower one. The famous 270% figure comes from one retailer's observational data. I found no direct research on what a store with no reviews should do, so the options below are reasoned rather than tested.

### Cited Findings
- Purchase likelihood at five reviews is 270% greater than at none. This is from **one high-end gift retailer** (about 15.5 million page views, 1,800 products, 7.8 million users over a year), not across the board. Moderate; observational, 2017. The data partner was PowerReviews. [Vendor-linked] — [Spiegel Research Center](https://www.xait.com/hubfs/Spiegel_Online-Review_eBook_Jun2017_FINAL.pdf)
- Uplift at the same retailer: 190% for lower-priced and 380% for higher-priced products (some secondary sources wrongly say 370%). — [Spiegel Research Center](https://www.xait.com/hubfs/Spiegel_Online-Review_eBook_Jun2017_FINAL.pdf)
- Nearly all the gain comes within the first 10 reviews and most within the first five. Lower-priced items need only 2-4 reviews for a significant effect; higher-priced need at least five. — [Spiegel Research Center](https://www.xait.com/hubfs/Spiegel_Online-Review_eBook_Jun2017_FINAL.pdf)
- **Against common advice:** purchase likelihood peaks at 4.0-4.7 stars and falls toward 5.0; products at 4.7-5.0 sold less than those at 4.2-4.7, suggesting "too good to be true". — [Spiegel Research Center](https://www.xait.com/hubfs/Spiegel_Online-Review_eBook_Jun2017_FINAL.pdf)
- Verified-buyer badges improved the odds of purchase by 15%. Verified buyers averaged 4.34 stars against 3.89 for anonymous reviewers, based on about 122,000 reviews. The report recommends following up by email and sampling new items, and asks retailers to label verified buyers clearly. — [Spiegel Research Center](https://www.xait.com/hubfs/Spiegel_Online-Review_eBook_Jun2017_FINAL.pdf)
- Australian consumer guidance says a lack of reviews does not prove a store is legitimate, since scam sites come and go, and suggests searching the store's name with "scam". — [CHOICE](https://www.choice.com.au/shopping/online-shopping/buying-online/articles/how-to-spot-a-fake-fraudulent-or-scam-website)
- Australian rules, briefly: creating or arranging fake reviews is unlawful; incentives must be disclosed; negative reviews should not be removed unless genuinely believed fake, with records kept. An ACCC sweep of 137 businesses found 37% had concerning conduct. [Excerpt: the ACCC page returned 403; see the law researcher's notes] — [ACCC](https://www.accc.gov.au/business/advertising-and-promotions/online-product-and-service-reviews); [ACCC media release](https://www.accc.gov.au/media-release/scrutiny-of-influencers-and-businesses-for-misleading-advertising-and-online-reviews-continues)

### Inferences
- The 270% is likely overstated as a causal number. Products that collect reviews are often already selling well and have had longer on sale, and percentages from a low base look large. Read it as "the first few reviews matter a lot", not as a forecast.
- Because the first five matter most, a new store should aim for about five genuine reviews on its top few products rather than thin coverage across all. Post-delivery email requests and disclosed samples to real customers fit the Spiegel recommendations and the ACCC limits.
- Do not hide or filter out lower ratings. Beyond the law, a few honest critical reviews may help believability.
- Until reviews exist, show other checkable proof: named founder and business, sourcing detail, batch or lab information if real, and an honest "New: be the first to review" rather than empty stars. An off-site footprint matters too, since Australians are told to search for the store elsewhere.

### Gaps
- No controlled study was found on a store with zero reviews, or comparing substitutes such as guarantees or founder stories.
- Spiegel's data is from 2017 or earlier, and I found no independent replication for food specifically. I also tried and failed to verify the "love of large numbers" research on review counts, so it is excluded.

## Australian phone versus desktop share, phone problems, and page speed

### Takeaway
"Mainly phones" is only partly supported in Australia. Measured web traffic is split almost evenly, and surveys put online purchases at 42%-61% on mobile. Speed has real evidence behind it, but the best-known numbers are Google-linked and should not be taken as a forecast.

### Cited Findings
- **Against the brief's assumption:** Australian web use in October 2026 was mobile 48.56%, desktop 48.49%, tablet 2.95%. Strong as a measure of general web traffic, but it is not ecommerce-specific. — [StatCounter](https://gs.statcounter.com/platform-market-share/desktop-mobile-tablet/australia)
- 61% of Australian consumers made their latest online transaction on mobile, and 43% their latest retail purchase including in-store (2,174 consumers, Oct-Dec 2024). Moderate. [Vendor: commissioned by Visa] — [PYMNTS](https://www.pymnts.com/?p=2913287)
- 47% of Australians prefer smartphones for online purchases or payments (2025). This measures preference, not share, and blogs often misquote it. [Vendor: PayPal] [Excerpt] — [PayPal](https://www.paypalobjects.com/marketing/web24/au/paypal_ecommerce_index_report_2025_v5.pdf)
- Mobile devices make up 42% of Australian online purchases, up from 36% in 2020. [Vendor] [Excerpt] — [PPRO](https://www.ppro.com/countries/australia)
- Payment on phones: 35% of Australians used third-party one-click checkout for their last online purchase (global 17%), and only 21% used credentials stored with the merchant (global 45%). Moderate (2024). [Vendor] — [PYMNTS](https://www.pymnts.com/?p=2913287)
- Mobile converts lower: one vendor blog gives desktop 3.9% against mobile 1.8%, with no Australian breakdown. Weak. [Vendor] — [Stellar](https://www.gostellar.app/blog/ecommerce-conversion-rate-2026-benchmarks-and-tactics)
- 59% of mobile sites rate "mediocre" or worse on checkout UX, and 59% of desktop sites too, so mobile checkouts are not rated clearly worse. Moderate (2026, 44,000+ scores). — [Baymard Checkout UX 2026](https://baymard.com/research-articles/current-state-of-checkout-ux)
- Speed, randomised tests: Vodafone's A/B test of visually identical pages found 31% better LCP gave 8% more sales (2021). Rakuten 24's A/B test gave 33.13% higher conversion, 53.37% revenue per visitor and 15.20% order value. Moderate-strong design, but single landing pages published by Google, with successes likely more visible than failures. [Vendor-linked] [Excerpt] — [web.dev Vodafone](https://web.dev/case-studies/vodafone); [web.dev Rakuten](https://web.dev/case-studies/rakuten)
- Deloitte's "Milliseconds Make Millions" (published 2020, data from 2019): 37 brands, over 30 million sessions, 30 days. For a 0.1 s improvement, retail conversion rose 8.4% and spend rose 9.2%. Moderate-weak: commissioned by Google, correlational, European and American brands, and the gain needed all four speed metrics improving across every page in the journey. First Meaningful Paint is now deprecated. Luxury saw the largest percentage gains, but its rates are small to begin with. — [web.dev](https://web.dev/case-studies/milliseconds-make-millions)
- "53% of mobile visits are abandoned over 3 seconds": Google 2016, 10,000+ domains. Weak and dated; sources disagree on the date and it should not be used as a threshold. [Vendor] [Excerpt] — [Think with Google](https://thinkwithgoogle.com/_qs/documents/57/mobile-page-speed-new-industry-benchmarks.pdf)

### Inferences
- Design for phones first, but do not treat desktop as minor. Desktop may still carry many purchases, and the store's own analytics (split by country) should replace all of these numbers once there is traffic.
- Apple Pay, Google Pay or PayPal likely matter more in Australia than saved card accounts, given the one-click and stored-credential figures.
- Speed is worth protecting, with attention on image weight since premium design relies on large photos. Use a modest planning assumption rather than quoted percentages, and if the server is far from Australia, test load times from there.

### Gaps
- No Australian ecommerce device share was found from analytics data. The Australia Post report's extracted text gave no phone-versus-desktop split (some charts may not extract as text).
- A search summary gave Monetate 2024 conversion rates of 2.2% mobile and 4.4% desktop. The two pages I checked did not contain them, so I could not trace the figure and it should not be quoted.
- I searched for but could not verify the Bing/Kohavi 100 ms experiments or the Portent 2022 study, so neither is cited here. They should not be quoted from memory.
- No speed study specific to small or specialty food stores was found.

## What makes a store look premium or cheap, and does it change what people will pay?

### Takeaway
The best evidence supports space and simplicity as quality signals, with effects on preference, sales and even taste. However, most of it is from physical displays, packaging and print rather than websites. I found no study showing that premium web design raises willingness to pay, or that it backfires when there is no proof.

### Cited Findings
- More space between products raised perceived value, store prestige, purchase likelihood, total sales and even taste ratings, across lab and field studies (Sevilla & Townsend, Journal of Marketing Research, 2016). Strong design, but I saw abstracts and summaries only and could not confirm how much of it was online. A cost: fewer products on display. [Excerpt] — [Fashion United](https://fashionunited.com/news/retail/shoppers-prefer-to-buy-products-with-more-space-around-them-says-study/2016112513756); [Psychology Today](https://psychologytoday.com/nz/blog/general-intelligence/201612/what-drives-consumer-decisions-the-shelf)
- Simple packaging raises willingness to pay through perceived purity, but not for indulgence goals or store brands (2024). The only direct willingness-to-pay evidence found, and it concerns packaging. [Excerpt] — [Ton, Smith & Sevilla](https://experts.illinois.edu/en/publications/symbolically-simple-how-simple-packaging-design-influences-willin/)
- **Caution for a multi-country store:** three studies found white space is not simply a sign of spending power, and its meaning differs across cultures (2013, print ads). Moderate. [Excerpt] — [International Journal of Research in Marketing](https://ideas.repec.org/a/eee/ijrema/v30y2013i3p211-218.html)
- White space gets its meaning through history and convention, not inherently (2006). Separately, 31 creative directors said they use it partly to convey prestige (2012, a small survey of opinion). [Excerpt] — [Journal of Consumer Research](https://ideas.repec.org/a/oup/jconrs/v33y2006i1p82-90.html); [Journal of Business Research](https://econpapers.repec.org/RePEc:eee:jbrese:v:65:y:2012:i:6:p:855-860)
- Web aesthetics (formality and appeal) affect perceived service quality, satisfaction and intentions. Price was not part of the model (Journal of Retailing, 2011). Moderate. [Excerpt] — [Wang, Minor & Wei](https://ideas.repec.org/a/eee/jouret/v87y2011i1p46-58.html)
- Appeal judgements form within 50 ms and match slower judgements (Lindgaard, 2006). Moderate for appeal, but it does not measure staying or buying, and press coverage overstates it. [Excerpt] — [Nature news](https://www.nature.com/news/2006/060109/full/news060109-13.html)
- **Against "less text looks premium":** in an online payment scenario, more text-based complexity went with more trust, while image-based complexity lowered credibility (2014). Moderate-weak, single study. [Excerpt] — [Springer](https://rd.springer.com/content/pdf/10.1007/978-3-319-07227-2_10.pdf)
- Presentation flaws lowered perceived site quality and through it purchase intention (272 students; JMIS, 2005). Moderate-weak and old. Stanford also advises avoiding errors "no matter how small" and showing restraint with promotional content (2002). [Excerpt for JMIS] — [Everard & Galletta](https://jmis-web.org/articles/326); [Stanford](https://credibility.stanford.edu/guidelines)
- Visual appeal related to trust in a 40-person Dutch experiment, and had a stronger effect than ease of use in another. Weak-moderate, small samples. [Excerpt] — [University of Twente](https://research.utwente.nl/en/publications/effects-of-information-usefulness-visual-attractiveness-and-usabi-2/); [AMCIS 2011](https://aisel.aisnet.org/amcis2011_submissions/122)
- **Goes against the proposed trade-off:** in a small experiment (69 people), high-appeal sites were rated more trustworthy and less risky even when not actually trustworthy. Weak: a conference paper. [Excerpt] — [IADT](https://onshow2020.iadt.ie/?p=309)
- Ratings of 4.7-5.0 seem "too good to be true" (2017), the nearest related evidence that overclaiming can backfire. Moderate, but about review scores, not design. — [Spiegel Research Center](https://www.xait.com/hubfs/Spiegel_Online-Review_eBook_Jun2017_FINAL.pdf)

### Inferences
- Well supported for this store: generous space around products, few promotions, and no typos or broken details. Cheap-looking signals, on the evidence, include crowding, heavy promotion and small errors.
- Do not strip out detail to look premium. Lab evidence favours useful text for trust, and the product findings favour specifics such as weight and origin. Short does not need to mean vague: keep restraint in the visual design and put detail in layers.
- The best-supported position on the trade-off: design seems to raise trust on first view, not lower it, so the risk is not that premium looks suspicious at first sight. The risk appears later, when an Australian shopper checks for reviews, company details and domain age and finds little behind the look. This is reasoning, not a finding.
- Space costs more scrolling on phones, so it pulls against showing products quickly. Test on real phones instead of adopting desktop proportions.

### Gaps
- No study was found showing premium **website** design changes willingness to pay, or expected price.
- No direct study was found on a trust penalty when premium design lacks proof.
- A search summary mentioned a 2017 study on background colour and price perception. I could not trace it to a checked source, so it is excluded.
- No food-store-specific research on image quality and perceived quality was found. Image-quality claims from image-tool vendors were excluded.

## Accessibility basics that affect sales

### Takeaway
The standards and the failure rates are firmly documented, and text on photo banners is a known weak spot. Evidence that fixing contrast directly lifts sales was not found, so the sales argument is reasoned: people cannot act on text they cannot read.

### Cited Findings
- WCAG 2.2 SC 1.4.3 (AA): at least 4.5:1 for text, 3:1 for large text (18 pt, or 14 pt bold; about 24 px and 18.5 px). Not rounded, so 4.499:1 fails. Thin fonts may need more than the ratio suggests. Failure F83 covers background images without enough contrast. Strong (formal standard). — [W3C](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html)
- WebAIM Million, February 2026: 83.9% of the top million home pages have low-contrast text (79.1% in 2025), averaging 34 instances per page. Shopping home pages (95,039) averaged 71.0 detected errors, 26.6% above average, with Shopify at 75.1. Strong as a measure of automated failures only. — [WebAIM](https://webaim.org/projects/million/)
- NN/g's guidance on text over images: small changes such as overlays keep text readable; test against all images that might appear, since a fix for one may fail on another. One example headline over clouds failed even 3:1. Moderate-weak (expert guidance). [Excerpt] — [NN/g](https://www.nngroup.com/articles/text-over-images/)
- The Victorian Government recommends placing text on a flat colour block when a photo makes it hard to read. Guidance, not a test. [Excerpt] — [Victoria Government](https://www.vic.gov.au/hero-banners-digital-guide)
- Moving content needs a pause, stop or hide control (WCAG 2.2.2). Strong (standard). — [W3C](https://www.w3.org/WAI/WCAG22/Understanding/pause-stop-hide.html)

### Inferences
- With the photo banners in place, check the worst patch of the photo behind the text on phone crops, not just desktop, since cropping changes what sits behind the words. Spice photos often have busy, high-contrast textures, so an overlay or solid text panel may be needed.
- Automated tools generally struggle with text over photos, so the real rate of this failure is probably higher than reported. Check by hand.
- Thin elegant fonts, which are common in premium design, conflict directly with the note on thin fonts in WCAG. Weigh this before choosing type.

### Gaps
- No credible study was found directly connecting contrast fixes with revenue.
- The pages I read do not set a minimum text size for phones, so no sourced number is given here.

## First-time visitors: what must be understood in the first few seconds?

### Takeaway
A first-time visitor needs to quickly learn who this is, what it sells, and what to do next, and should see real products right away. The guidance is consistent but mostly expert opinion, and I found no study giving a precise time limit other than for visual appeal.

### Cited Findings
- NN/g's homepage principles (March 2024): communicate who you are and what you do with a clear tagline and relevant imagery; show specific samples rather than generic category links; keep key content above the fold and signal that more lies below; show logo, tagline and headline without animation. Seasonal or promotional content that does not represent the core offering can mislead. Avoid autoplaying video, stacked popups and splash screens. Moderate-weak: expert guidance with examples, not a controlled study. — [NN/g](https://www.nngroup.com/articles/homepage-design-principles/)
- NN/g states that "failing to communicate a site's purpose at a glance causes potential customers to abandon the site", citing studies in general terms. Weak as evidence for the precise claim. — [NN/g](https://www.nngroup.com/articles/homepage-design-principles/)
- A short tagline matters most for newer or lesser-known organisations; vague or jargon-heavy ones confuse. Only 36% of sites complied with the tagline guideline. Weak-moderate and old. [Excerpt] — [NN/g 113 guidelines](https://www.nngroup.com/articles/113-design-guidelines-homepage-usability/); [NN/g Tagline Blues](https://www.nngroup.com/articles/tagline-blues-whats-the-site-about/)
- Appeal is judged within about 50 ms, and it may colour later judgements. It does not test understanding of the offer. [Excerpt] — [Nature news](https://www.nature.com/news/2006/060109/full/news060109-13.html)
- Stanford's guidelines (2002): show that a real organisation and real people stand behind the site. Weak-moderate, old but consistent with current Australian scam guidance. — [Stanford](https://credibility.stanford.edu/guidelines)
- Australia Post's 2026 advice: "Keep messaging simple, make savings clear, reinforce value" and use social proof on product pages. Opinion, not a test. [Vendor] — [Australia Post 2026](https://stest.npe.auspost.com.au/content/dam/ecommerce-report/australia-post-ecommerce-report-2026.pdf)

### Inferences
- For a cross-border spice store, the first screen on a phone probably needs to answer five things: (1) what this is (spices, in plain words); (2) why it is worth more (one specific claim such as origin or freshness); (3) whether it ships to me, in my currency; (4) real product visible, or clearly just below; (5) one obvious next action. Items 3 and 4 are my addition based on the cross-border and homepage findings.
- A poetic tagline with no mention of spices would fail the NN/g test for an unknown brand, however premium it sounds. Clarity first, with mood coming from the image and type.
- A popup on arrival works against the guidance above. If a country or currency selection is needed, auto-detect it and allow correction without blocking the page.

### Gaps
- The popular "10-20 seconds" stay-or-leave figure could not be confirmed from the sources found, so it is not used.
- No research was found on first-screen comprehension specifically for food, or on phones, or for cross-border stores. A short five-second test with Australian users could fill this cheaply.
