---
title: "Click-to-WhatsApp Ads (CTWA): Complete 2027 Guide to Setup, Costs & Tracking"
meta_title: "Click-to-WhatsApp Ads (CTWA): 2027 Setup, Cost & CAPI Guide"
meta_description: "Set up Click-to-WhatsApp ads (CTWA), cut India messaging costs, qualify leads with AI agents and Flows, and track ROI via CAPI."
slug: "click-to-whatsapp-ads-guide"
target_url: "https://leminai.com/click-to-whatsapp-ads-guide/"
date: "2026-12-23"
author: "LeminAi Team"
category: "WhatsApp Business API"
featured_image: "./featured-image.jpg"
featured_image_alt: "Click-to-WhatsApp Ads (CTWA) flow from social feed ad click to AI-assisted WhatsApp chat, native Flows checklist, and rising ROAS analytics"
diagram_asset: "./ctwa-capi-flow.svg"
setup_diagram_asset: "./meta-ads-manager-setup.svg"
faq_schema: "./faq-schema.json"
primary_keyword: "click-to-whatsapp ads"
secondary_keywords:
  - "CTWA"
  - "click to whatsapp ads india"
  - "how to set up click to whatsapp ads"
  - "click-to-whatsapp ads cost in india"
  - "meta ads manager"
  - "conversions api (CAPI)"
  - "ctwa_clid"
  - "BSUID"
  - "whatsapp flows"
  - "whatsapp status ads"
  - "whatsapp ai agents"
  - "free entry point window"
---

# Click-to-WhatsApp Ads (CTWA): Complete 2027 Guide to Setup, Costs & Tracking

If you run Facebook or Instagram ads in India, **Click-to-WhatsApp ads (CTWA)** fix the biggest leak in your funnel. Instead of sending users to a slow web page or a long form, a tap opens a direct 1:1 WhatsApp chat with your team.

Buyers already check WhatsApp all day. They prefer to ask a quick question before they pay. That makes CTWA much smoother than static web forms. Read our [WhatsApp free entry point window](/whatsapp-free-entry-point-window/) guide or [book a demo](/meeting/) to automate your replies.

In **2027**, boosting a post and replying by hand will not cut it. Meta changed India service message rates on **October 1, 2026**, rolled out **WhatsApp Status Ads**, and added **BSUIDs** for WhatsApp Usernames. Winning teams now pair CTWA with **AI agents, WhatsApp Flows, Conversions API (CAPI) tracking, and cross-channel follow-ups**.

This guide walks you through everything. You will learn Meta Ads Manager setup, India cost math, `ctwa_clid` tracking, and ways to filter out junk leads.

---

## 📌 Key Takeaways

- **What CTWA ads are:** They are Facebook and Instagram ads whose button opens a WhatsApp chat instead of a web page.
- **No separate app needed:** You build, budget, and run every CTWA ad inside **Meta Ads Manager**.
- **Big cost savings after Oct 1, 2026:** Regular India service chats now cost **₹0.115 per reply (excl. GST)** after 1,000 free monthly replies per number. CTWA chats unlock Meta's [free entry point window](/whatsapp-free-entry-point-window/) when you reply within 24 hours.
- **Fix lead quality with CAPI + `ctwa_clid`:** Website pixels cannot see inside WhatsApp. Send `ctwa_clid` back through **Meta Conversions API (CAPI)** so Meta hunts for real buyers, not people who just type "Hi".
- **Track `BSUID` along with phone numbers:** Save each user's `BSUID` and `ctwa_clid` in your CRM so WhatsApp Usernames never break your tracking.
- **Use WhatsApp Flows and cheap fallbacks:** Collect lead details inside chat with **WhatsApp Flows**. When a free window closes, reach cold leads via **RCS or Web Push** before paying **₹0.8631** (excl. GST) per WhatsApp marketing template.

---

## What Are Click-to-WhatsApp Ads (CTWA)?

**Click-to-WhatsApp ads** (also called **click-to-chat ads**) run on Facebook and Instagram. Each ad uses a **Send WhatsApp Message** button.

Here is what happens when someone taps your ad:

1. WhatsApp opens right away to a chat with your business.
2. A short pre-filled prompt appears in their text box. All they do is hit Send.
3. As soon as they send that line, your **WhatsApp Business App** or **WhatsApp Business API** tool takes over.

Every CTWA chat starts because the user chose to text you. That is why it converts so well for D2C brands, Shopify stores, real estate, clinics, coaching, and local services.

---

## Click-to-WhatsApp Ads vs Lead Form Ads vs WhatsApp Status Ads

Marketers often mix up CTWA, Instant Forms, and Status Ads. This table shows how they differ.

| Factor | Click-to-WhatsApp Ads (CTWA) | Meta Lead Form Ads | WhatsApp Status Ads (Updates Tab) |
|---|---|---|---|
| **Where it runs** | Facebook & Instagram Feeds, Stories, Reels | Facebook & Instagram Feeds, Stories, Reels | WhatsApp **Updates** tab |
| **User flow** | Opens a direct 1:1 WhatsApp chat | Opens an in-app form | Full-screen Status card that opens a chat |
| **Drop-off rate** | Very low. Feels like texting a store. | Medium. Manual typing causes errors. | Low. Native to WhatsApp. |
| **Lead quality** | Verified active WhatsApp user | Often gets fake phone numbers | High mobile attention |
| **Automation** | Bots, **AI agents**, catalogs, **WhatsApp Flows** | Needs CRM webhook and slow phone calls | Works with chat bots once clicked |
| **Best for** | D2C sales, demos, bookings, high-intent chats | Simple sign-ups with no questions | Brand recall and quick chat starts |

*Note:* Meta keeps WhatsApp Status Ads inside the **Updates** tab only. They never appear in personal chats, groups, or calls. Rollout varies by ad account, so check your placements in Ads Manager.

---

## What You Need Before Running CTWA Campaigns

Get these five basics ready before you launch your first ad:

1. **Meta Business Portfolio:** Verified and active in Business Manager.
2. **Facebook Page and Instagram Account:** Both linked to that Business Portfolio.
3. **Active Meta Ad Account:** Set up with INR billing or a valid card.
4. **Linked WhatsApp Number:** Use the free **WhatsApp Business App** for small shops. Use the **WhatsApp Business API** (via LeminAi) if you need AI agents, a team inbox, CRM sync, and CAPI tracking.
5. **Fast First Reply:** Decide what sends in the first 5 seconds. Leaving paid clicks in an empty inbox wastes money.

> Not sure which tool fits best? Read our guide: [WhatsApp Business App or API: Which Solution Is Right for Your Business in 2026?](https://leminai.com/whatsapp-business-app-vs-api/)

---

## How to Set Up Click-to-WhatsApp Ads in Meta Ads Manager (Step-by-Step)

You do not need a separate "WhatsApp Ads" app. Build every campaign inside **Meta Ads Manager**.

![5-step Click-to-WhatsApp Ads setup inside Meta Ads Manager](./meta-ads-manager-setup.svg)

### Step 1: Pick Your Campaign Goal
Open Meta Ads Manager and click **+ Create**. Pick one of these three goals:
- **Engagement:** Good when you are new and want steady chat volume.
- **Leads:** Good once you track lead quality events.
- **Sales:** Best when paired with **CAPI** so Meta bids for buyers, not casual clicks.

### Step 2: Choose Messaging Apps and WhatsApp
At the **Ad Set** level, follow these steps:
1. Set **Conversion location** to **Messaging apps**.
2. Set **Ad type** to **Click to message**.
3. Check **WhatsApp**, uncheck other apps, and select your linked number.

### Step 3: Set Budget, Audience, and Placements
- Keep targeting broad and clean at first. Do not stack too many tight filters early on.
- Test **Advantage+ Placements**. If you see low-intent chats, split **Instagram Reels** and **Stories** from Feeds to compare quality.
- Once you have enough sales data, switch optimization from raw chats to actual conversions.

### Step 4: Write Clear Ad Copy and Creative
Tell buyers what happens the moment they tap your ad.
- **Weak CTA:** "Learn more about us."
- **Strong CTA:** "Tap for 2BHK floor plans and price sheet on WhatsApp" or "Text us for your skin routine + ₹200 off."

Use 9:16 vertical videos for Reels and Stories. Use square or 4:5 creatives for Feeds. Show the product in action and list a starting price so window-shoppers skip the click.

### Step 5: Set the Pre-Filled Welcome Message
Under **Message template**, add a clear greeting and 2 or 3 quick-reply buttons.
- **Greeting:** "Hi! Tell us what you need and our team will share prices right here."
- **Quick prompts:** Skip generic lines like "Hello!". Use clear intents like "Share 2BHK price & brochure", "Book a free demo", or "Track my order".

Clear prompts let your chatbot or AI agent route each buyer down the right path in seconds.

---

## Click-to-WhatsApp Ads Cost in India (Post-October 1, 2026 Pricing)

When you budget CTWA in India, track **two separate costs**:

1. **Meta Ad Spend:** What you pay Meta Ads Manager for clicks and chats.
2. **WhatsApp API Fees:** What you pay Meta for messages sent outside free windows.

### India Cost Snapshot (Late 2026 / 2027)

| Cost Item | India Rate (Excl. GST) | Notes |
|---|---|---|
| **CTWA Ad Spend** | **~₹15 – ₹60** per chat start | Varies by niche, city tier, and ad creative |
| **User's First Message** | **Free** | Always free |
| **Free Entry-Point Window (CTWA)** | **Free** | Unlocks when you reply within 24 hours |
| **Service Reply (24h window)** | First **1,000/mo free** per number, then **₹0.115** | Applies to organic non-CTWA chats |
| **Utility / Auth Template** | **₹0.115** *(~₹0.136 incl. GST)* | Order updates, reminders, OTPs |
| **Marketing Template (outside free window)** | **₹0.8631** | Applies when you text cold leads later |

> **Free Entry-Point Window (FEP) vs. 24-Hour Window:**
> - **Length:** Used to be **72 hours (3 days)**. Meta now gives **up to 7 days** on qualifying CTWA and Facebook Page CTA chats.
> - **24-Hour First Reply:** You **must reply within 24 hours** of the lead's first message. If you miss 24 hours, the free window never opens.
> - **Fees vs. Format:** The FEP waives message fees for up to 7 days. After 24 hours of user silence, you still need an approved template (sent for ₹0 while FEP is active). Read our full [WhatsApp free entry point window guide](/whatsapp-free-entry-point-window/).

Want the full rate card? Read our update: [WhatsApp API New Pricing 2026: Oct 1 Changes & India Rates](https://leminai.com/whatsapp-api-new-pricing/).

### How Much Money CTWA Saves
Say your ads bring in **10,000 chats a month** and you send 6 replies per lead. That is 60,000 outbound messages. On paid service rates outside a free window, 59,000 extra replies would cost **₹6,785 + GST** (~₹8,007) every month. Closing leads inside the free CTWA window wipes out those messaging fees.

---

## Turning Clicks Into Sales: AI Agents & WhatsApp Flows

Most CTWA campaigns fail because replies come late or feel robotic. A buyer's interest is highest in the first 60 seconds.

```mermaid
flowchart LR
    A["Meta Ad (FB / IG / Reels)"] -->|"User taps & sends message"| B["WhatsApp Webhook\n(referral.ctwa_clid + BSUID)"]
    B --> C["Instant AI Agent\n+ WhatsApp Flows"]
    C -->|"Qualified / Purchase"| D["CRM Sync + Team Inbox"]
    D -->|"action_source: business_messaging"| E["Meta CAPI\n(Optimizes Ad Delivery)"]
    C -->|"Drop-off after free window"| F["RCS / Web Push Follow-Up\n(Lower Re-Engagement Cost)"]
```

### 1. Instant AI Agents
Keyword bots fail the second a buyer asks, "Can you deliver to Pune by Friday?" Smart **WhatsApp AI agents** trained on your catalog and policies can:
- Reply in **0 seconds**, day or night.
- Answer open questions clearly and naturally.
- Ask 2 or 3 quick questions (budget, city, timeline) to spot **qualified leads** and skip junk chats.
- Pass hot buyers to your sales team inside a **shared inbox** with a short summary.

### 2. Fast In-Chat Forms With WhatsApp Flows
Do not make buyers type six replies to book a demo. Trigger a **WhatsApp Flow** instead. It opens a clean native form right inside the chat for:
- Demo or clinic slot bookings
- Real estate site-visit forms (BHK, budget, date)
- Product quizzes and COD order checks

Flows cut drop-offs and help you collect clean data before the free window closes.

### 3. Cheap Re-Engagement After Day 7 (Save ₹0.8631/Template)
Once a lead goes cold and the free window ends, sending repeat WhatsApp templates at **₹0.8631** each eats your profit fast.

With **LeminAi**, you can shift cold leads to lower-cost **RCS messaging** or **Web Push** alerts. Save paid WhatsApp templates for high-intent buyers only.

---

## Click-to-WhatsApp Ad Playbooks by Industry

The best campaigns match a clear ad promise with an instant chat flow:

| Industry | Ad Promise | Pre-Filled Prompt | Chat Flow & Goal |
|---|---|---|---|
| **D2C & Shopify** | "Get your skin routine + ₹200 off on WhatsApp" | "Help me pick a product + claim ₹200 off" | AI product pick → catalog → Shopify checkout & COD check |
| **Real Estate** | "Get 2BHK/3BHK floor plans & price sheet" | "Send 2BHK price & brochure" | Budget filter → WhatsApp Flow site visit → CRM + CAPI event |
| **EdTech** | "Check batch fees & book a free call" | "Send syllabus & batch dates" | Goal quiz → counselor slot → call reminder |
| **Clinics** | "Check today's doctor slots & fees" | "Book a clinic slot today" | Location & slot Flow → instant booking |

---

## Tracking CTWA ROI With CAPI, `ctwa_clid` & `BSUID`

This is where most CTWA setups fall short. On a website, Meta's Pixel tracks sales with cookies (`fbclid`). Inside WhatsApp, there are no cookies.

If you never send sales data back to Meta, the ad system keeps hunting for cheap users who say "Hi" and vanish.

### 1. Save `referral.ctwa_clid` on the First Webhook
When a user texts you from a CTWA ad, Meta's webhook sends a `referral` object with **`ctwa_clid`** and the Ad ID. Store `ctwa_clid` and the timestamp in your CRM right away.

### 2. Store `BSUID` Alongside Phone Numbers
Meta uses **Business-Scoped User IDs (`BSUID`)** for **WhatsApp Usernames**. Some users can now text you without sharing a raw phone number.
- Do not lock your CRM database to phone numbers alone.
- Save **`BSUID`** with **`ctwa_clid`** so every user stays trackable.

### 3. Send Events Back via Meta Conversions API (CAPI)
When a lead qualifies, books a call, or buys, fire a server event via **CAPI for Business Messaging**:
- Set `action_source` to `"business_messaging"`
- Set `messaging_channel` to `"whatsapp"`
- Pass the raw **`ctwa_clid`** inside `user_data` with the purchase value
- Send events inside Meta's **7-day attribution window**

Once Meta sees real sales, optimize your ad set for purchases instead of cheap chats. Your junk lead rate will drop fast.

---

## 7 Quick Tips to Lower Your Cost Per Sale

1. **Show starting prices in the ad:** Listing "Plans from ₹2,999/mo" stops casual clicks early.
2. **Use specific quick-reply prompts:** Swap "Hi, tell me more" for buying actions so your AI routes leads fast.
3. **Reply in under 60 seconds:** Lead intent drops sharply after a 5-minute wait.
4. **Track Cost per Qualified Lead (CPQL):** A ₹15 chat that never buys costs more than a ₹45 chat that closes.
5. **Watch click-to-chat drop-off:** If link clicks are high but chats are low, simplify your pre-filled prompt.
6. **Build retargeting lists:** Group buyers, hot leads, and drop-offs into Custom Audiences and Lookalikes.
7. **Fix weak metrics step by step:** High CPM? Test a new Reels hook. Low chat starts? Fix the CTA. High chats, zero sales? Turn on CAPI and tighten your Flow questions.

---

## Common CTWA Mistakes to Avoid

- Sending paid ad clicks into a manual inbox with no after-hours reply.
- Skipping `ctwa_clid` and CAPI so Meta optimizes for empty "Hi" messages.
- Assuming every user's phone number will appear instead of saving `BSUID`.
- Blasting pricey ₹0.8631 marketing templates to every cold lead after Day 7.
- Dumping all leads into one broadcast list without tagging the source Ad ID.

---

## Frequently Asked Questions (FAQs)

### 1. What is the difference between Click-to-WhatsApp ads and standard Facebook or Instagram ads?
Standard ads send users to a web page or static form. Click-to-WhatsApp ads open a direct 1:1 WhatsApp chat right away. That cuts drop-offs and lets you qualify buyers and share catalogs in chat.

### 2. Should I use Click-to-WhatsApp ads or lead form ads?
Pick **CTWA** when buyers ask questions before buying, such as in D2C, real estate, EdTech, or clinics. Pick **lead form ads** only when a quick name-and-number form works and your team calls leads back.

### 3. Do I need the WhatsApp Business API to run Click-to-WhatsApp ads?
No. Small shops can run basic ads with the free **WhatsApp Business App**. However, you need the **WhatsApp Business API** for AI agents, WhatsApp Flows, a shared team inbox, CRM sync, and CAPI tracking.

### 4. Do Click-to-WhatsApp ads work on Instagram?
Yes. You can run CTWA across Instagram Feed, Stories, and Reels as well as Facebook placements from Meta Ads Manager.

### 5. How much does it cost to run Click-to-WhatsApp ads in India?
Ad auction spend in India often runs around **₹15–₹60 per chat started**, depending on your niche. If you reply within 24 hours, CTWA chats enter Meta's free entry-point window. Outside free windows, India API rates (excl. GST) are **₹0.115** for service, utility, and auth messages (after 1,000 free monthly service replies per number) and **₹0.8631** for marketing templates.

### 6. Can I run WhatsApp ads directly in a separate app ("WhatsApp pe ad kaise chalaye")?
There is no separate "WhatsApp Ads Manager" app. You can boost simple ads inside the WhatsApp Business App, or build full CTWA campaigns with CAPI tracking inside **Meta Ads Manager**.

### 7. What is the difference between the 24-hour service window and the CTWA free entry-point window?
The **24-hour service window** sets what you can send (free-form replies inside 24 hours, approved templates after). The **free entry-point window** sets billing—used to be **72 hours**, now **up to 7 days** when you reply within 24 hours—waiving Meta message fees while open.

### 8. How do I track which Click-to-WhatsApp ads actually generate sales?
Capture **`ctwa_clid`** and **`BSUID`** from your WhatsApp webhook, save them in your CRM, and send qualified lead or purchase events back via **Meta CAPI** with `action_source: "business_messaging"`.

### 9. How do I integrate Click-to-WhatsApp ads with my CRM or Shopify store?
Connect your WhatsApp Business API number through a platform like LeminAi. It reads incoming webhook fields (`ctwa_clid`, `BSUID`, Ad ID) and syncs contacts with your **CRM** or **Shopify** store automatically.

### 10. What makes a high-converting CTWA welcome message and ad creative?
Promise a clear next step inside WhatsApp, such as a price sheet, coupon, or slot booking. Pair it with 2 or 3 specific quick-reply prompts and list a starting price in the ad to filter out casual browsers.

---

## Ready to Turn Your Ad Clicks Into Revenue?

Getting clicks is the easy part. Turning them into sales—without losing leads to slow replies or costly templates—is what drives real ROI.

With **LeminAi**, you get the **WhatsApp Business API**, instant **AI agents**, **WhatsApp Flows**, **Meta CAPI tracking**, plus **RCS** and **Web Push** follow-ups in one place.

**[Explore LeminAi →](https://leminai.com/)**

### Related Guides on LeminAi
- [WhatsApp Free Entry Point Window: Message CTWA Leads Free](/whatsapp-free-entry-point-window/)
- [WhatsApp API New Pricing 2026: Oct 1 Changes & India Rates](https://leminai.com/whatsapp-api-new-pricing/)
- [WhatsApp Business App or API: Which Solution Is Right for Your Business in 2026?](https://leminai.com/whatsapp-business-app-vs-api/)
- [How to Set Up WhatsApp Business API: A Complete Guide](https://leminai.com/whatsapp-business-api-setup/)
- [WhatsApp Business API Use Cases – Top 10](https://leminai.com/whatsapp-business-api-use-cases/)
- [RCS Messaging vs WhatsApp API: Which Is Better for Customer Engagement?](https://leminai.com/whatsapp-api-vs-rcs-messaging/)
