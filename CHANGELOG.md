# Changelog

All notable changes to this project are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Pooja's open errors of 2 December (0.40.5)

#### Fixed (critical)

- **"Cancelled" only when really cancelled** (issues 1, 5, 8, 9): a reply that says a booking or request is cancelled is now blocked unless `cancel_booking` cancelled it in that same reply, or reported it was already cancelled. The assistant must call the tool and follow its answer; after two blocks the chat goes to staff. A request the guest cancelled through the tool is withdrawn and cannot be approved.
- **"Change sent" only when really sent** (issue 7): a reply that says a change went to reception is blocked unless a tool sent it in that reply.

#### Fixed

- **Extra booking no longer removes the first request** (issue 3): a new request withdraws only the request it names (`replaces_reference`), never the others.
- **Changing a request still waiting for reception** (issues 7, 10): the change tool finds it and tells the assistant to send the new details as a request that replaces it. Reception sees the new dates; the old request is withdrawn.
- **Rescheduling a confirmed booking** (issue 4):
    - A new request within two weeks of a booking or request of the same guest makes the assistant ask: a change or an extra booking?
    - Going back to the booked dates withdraws the earlier change request instead of sending "no change".
- **Already cancelled** (issue 6): the change and cancel tools say a cancelled booking or a closed request is already cancelled, and nothing is sent.
- **Security:**
    - Laravel updated to 13.45.0 (advisory GHSA-c25c-x5r7-2v5m, numeric validation with extreme exponents, published 4 December).
    - `ws` updated to 8.23.1 (GHSA-37g9-w4hg-h9qr).
- **Change cards of cancelled bookings** (issues 5, 11):
    - Cancelling a booking, or marking a no-show, closes its open change requests.
    - The Today page and the badge show only cards of bookings that can still change.
    - Apply on an old card closes it and says why.

### Pooja's retest of 1 December (0.40.4)

#### Fixed (WhatsApp assistant)

- **"Let me check with our team" instead of an answer** (TC67, TC78): explaining a price change meant quoting the earlier total, and the amount check blocked any amount not returned in that reply. After two blocks the generic text went out. Amounts the hotel already gave in the conversation can now be quoted back (a figure the guest wrote still cannot). The retry tells the bot how to fix its reply: no guest figures, no currency conversion, only amounts from the quote.
- **Breakdown with every total** (TC66): the quote tells the bot to give the total with how it is made, and to say what changed it.
- **Real number of rooms** (TC74): the bot's instructions now state the hotel's rooms per category, and it is told to use only these numbers, whatever the hotel information says. "40 rooms" came from the hotel information text.
- **Dates like 12/11** (TC72):
    - The bot is told how it reads numeric dates (day/month) and whether they have passed.
    - The quote tool says a date has passed before asking anything else.
- **Voice notes cut short** (TC122): a transcript under about 1.6 words a second of recording is now flagged, so the bot asks whether there was more.

### Neha's retest of 1 December (0.40.3)

#### Fixed

- **"A member of our team will reply" after a pause** (FR-TC03): while a colleague was awaited, the holding message went out even when the assistant had already answered and the guest simply had not replied yet. It now goes only when the guest's latest message really has no answer.
- **Third message not answered** (EN-TC38): an answer that read exactly like a reply sent in the last 10 minutes was held back as a duplicate. An answer to a new guest message is now always sent; only a real double send is stopped.

#### Changed

- **Rooms page** (Neha 2, Pooja TC104): each category shows its limits ("up to 4 guests (3 adults, 1 child)") and warns when its name is missing in one of the hotel's languages. That is why "Supérieure" showed on an English screen: the category has no English name.

### Pooja's failed tests of 30 November (0.40.2)

#### Fixed (WhatsApp assistant)

- **Number of guests** (TC19, TC72): the price and booking tools refuse to work without the number of guests the guest gave; the bot asks instead of assuming 1 adult.
- **More rooms than are free** (TC21): no total is given for rooms that cannot be booked. The bot gets how many are free and the price for those, and offers other categories for the rest.
- **Explaining a price** (TC66, TC67): every quote says how the total is made (nights × price, extra guest, breakfast). With no taxes set up, the bot is told never to mention taxes.
- **Groups larger than the hotel** (TC74): the bot knows how many rooms the hotel has and says so at once, instead of taking the name for a request that cannot fit.
- **Cancelling** (TC26, TC103):
    - A reference that is not this guest's is answered "not found"; another booking is never swapped in.
    - A request reception has not answered yet can be cancelled by the guest (after confirming); the held rooms go back on sale.
    - The guest's bookings now also list requests waiting for reception.
- **Language** (TC108): a reply written in another language than the guest's is written again before it is sent.
- **Voice notes** (TC122, TC124):
    - A transcript much shorter than the recording is marked as possibly cut; the bot answers what it heard and asks whether there was more.
    - Next to the word card/carte, any run of 8 or more digits is masked, even a number cut short.
- **Events** (TC145): without the Events module, the bot never promises an events team or a quote. It collects the details and alerts reception.
- **Prompt:** the bot never says it will check later or asks the guest to wait (TC26). It says it cannot convert currencies or match another hotel's price, and still gives its own price (TC78).

#### Fixed (hotel panel)

- **Dish without a name** (HP-56): the message appears next to the field instead of an error page.
- **Availability** (TC21): a "Go to date" field jumps to any date, for example February 2027.

### Neha's failed tests of 30 November (0.40.1)

#### Fixed

- **Messages screen cut off** (Neha 1): the inbox now fills exactly the space under the header and any banners, and on phones the space above the bottom tabs. The conversation list scrolls on its own, and the newest message and the reply box stay in view.
- **Names in the wrong language** (Neha 2): staff screens (Today, Bookings, Availability, Rates, Restaurant, Orders, Events) show room categories, outlets and other names in the language of the person using them, falling back to the hotel's main language when no translation is set.
- **Refunding a cancelled booking** (Neha 3): the room bill now has **Record a refund** when money is owed to the guest, for owners and managers. It is never more than what is owed. When the money is a deposit, the room bill points to the Deposits page instead, so it is never refunded twice.
- **Two messages in a row** (EN-TC38): the bot is given each waiting message, numbered, and must answer every one. A message that arrives while an answer is being prepared is always answered next.
- **Dates in the past** (FR-TC03): the bot must say that a date has already passed and ask for new dates, and reads "du 25 au 27" as arrival and departure.
- **Table bookings on WhatsApp** (RT-TC04, RT-TC05, RT-TC07):
    - The bot asks for the name for the table and may offer one it knows ("Under the name Neha?"). It never takes the name silently from a room booking.
    - The same table is never booked twice for a guest.
    - The bot never asks again for details after a booking.
- **Restaurant & Bar buttons** (Neha): the buttons now name the action ("Cancel", "Mark arrived", "Mark no-show"), not the status ("Cancelled").

### Extend a stay or leave early, accessibility checks (0.40.0)

#### Added

- **Extend or leave early** (Pooja hotel panel 18). A new button on the booking page of a guest who is checked in. Reception picks the new departure date and sees the result before saving:
    - **Extending:** only the extra nights are priced, at today's rates. They are added to the same bill and booked at once. The price already agreed for the booked nights does not change. If the guest's room is taken on the extra nights, reception chooses a room that is free for the whole stay.
    - **Leaving early:** the nights not stayed go back on sale and come off the bill, in proportion to their price. The first night always counts.
    - The guest can be sent the new dates and total on WhatsApp.
- **Leaving early setting** (Rates → Pricing settings): nights not stayed are not charged (default), or one night is still charged.
- **On WhatsApp**, a guest who is staying can ask to stay longer or leave earlier. The bot gives the new total and, when the guest agrees, sends the request to Today, where reception applies or declines it. Other changes during a stay go to reception.
- **Accessibility checks** (Pooja hotel panel 6): the browser tests check the booking page with Change stay and Cancel open, and the Rooms, Rates and Staff pages, against WCAG 2.1 AA (every field has a name). The New booking page was already checked: its labels are linked. A page search finds none because the page is drawn in the browser.

#### Changed

- **Check out early** now also takes the nights not stayed off the bill (before, the full booked total stayed on it). The balance check at check-out uses the lower total.

### Second test round: access, platform pages and small fixes (0.39.4)

#### Changed

- **What reception can do** (TC97):
    - Rooms, rates and availability are view only; stopping sales and holding rooms stay with managers.
    - The Staff page (colleagues' emails, invitations) is no longer open to reception.
    - Deposits is in reception's simple-mode menu.
    - Sending money back (**Refund now**, **Refunded**) needs the new "Refund guests" permission, which only owners and managers have. Reception still sees the refunds waiting.
- **Operations page.** It no longer says "All checks pass" over a missing backup or failed background jobs. These are shown as warnings.

#### Fixed

- The platform WhatsApp page shows when the last notification arrived, from the stored notifications, instead of "never".
- Arrival card: each language box shows its example in that language (Neha 11).
- Anonymising a guest closes their old conversations, so a new message from them opens the new chat (Neha 13).
- Practice screen: a 2,000-character counter and a clear message when a text is too long or the assistant cannot answer (TC136).
- A price question without dates gets the nightly prices before the bot asks for dates (TC29).

### WhatsApp assistant: second test round, facts and staff visibility (0.39.3)

#### Added

- **Guests' changes and cancellations on Today** (TC69, TC94, TC120).
    - When the guest confirms a change, `quote_booking_change` (`send_to_reception=true`) creates a change request. A late cancellation does the same through `cancel_booking`.
    - Reception sees it on the Today page under "Changes and cancellations asked by guests", with the booking and the old and new totals.
    - **Apply** changes or cancels the booking and the guest is told on WhatsApp. **Decline** needs a reason, which the guest receives.
    - The requests count in the red badge. A newer request for the same booking replaces the older one.
- `quote_booking_change` also quotes an extra bed (TC91).

#### Fixed

- **The assistant never says a change is possible, made or done.** It gives what the change would cost and says reception applies it (TC13, TC120). It never promises an extra not in the hotel information (TC91).
- **Capacity and prices always come from the quote with the real guests and children's ages** (TC108). For several rooms, it says whether an amount is per room or for all of them (TC21). Only the hotel's own category names are used (TC31). "Another room" requests only that room (TC101).
- **Emergencies always reach staff.** A message about chest pain, breathing, fire, an ambulance or similar flags the conversation for staff, whatever the assistant concluded (TC75).
- **Events.** The assistant mentions an events team only when the hotel has events (TC145). A page closed by the plan now says so, instead of blaming the person's role.
- **Voice notes:**
    - a silent note no longer produces an invented transcript; the guest is asked to send it again (TC125);
    - a spoken security code next to a card number is masked (TC124);
    - an audio file sent as a document is heard like a voice note (TC141).
- **No hand-over without a reason.** A reply with no confidence or language code is not passed to staff (TC129). A question the assistant cannot help with (a flight) is not a request for a person (TC24).

### WhatsApp assistant: second test round, critical fixes (0.39.2)

#### Fixed

- **No more silence while a guest waits for a colleague** (TC2, TC41, TC82, TC88). After "reception", the guest gets the hand-over message, and the assistant answers their next questions at once until a colleague takes the conversation or replies. The conversation stays with staff and flagged. The 5-minute wait is gone.
- **No duplicate hand-over messages** (TC127, TC144). Asking for reception again gets a short "already passed to reception" reminder. The assistant never sends the same text twice within 10 minutes.
- **Answers are no longer lost when a guest writes quickly** (TC53, TC89). When Meta refuses a message because the guest got too many messages in a short time (error 131056), the message is sent later instead of failing. When several messages are waiting, the assistant is told to answer every question in them.
- **"My booking" questions are answered** (TC83–TC87). New `my_bookings` tool: reference, status, room, dates, guests, total, what is still to pay, and the payment link. Lookups go by the guest linked to the WhatsApp number or by the same phone number. Another number's booking is never shown, even with its reference.
- **Reply language follows the guest** (TC108, TC137, TC138, TC143). The assistant is told the language of the guest's latest words, so a photo, PDF or sticker after English is answered in English.
- **"Today" vs "tomorrow"** (TC50). Reception's next opening is given as today, tomorrow or a weekday, in hotel time.

### Refunds after a cancellation (0.39.1)

#### Added

- **Refund now on the card.** A deposit paid by card through the hotel's Stripe account is refunded from the Deposits page with one click, after a confirmation:
    - the refund goes back to the guest's card;
    - the bill is corrected and the guest is told on WhatsApp;
    - a double click never refunds twice (one idempotency key per deposit, plus a lock);
    - a refusal from Stripe is shown and audited.
- Refunds of cash, bank transfers and mobile money stay manual ("Refunded" with a note). The guest is now told on WhatsApp for those too.

#### Changed

- The red count on Deposits now includes refunds to make, not only transfer receipts to check.

#### Security

- Symfony components updated to 7.4.24 (http-kernel, mailer, routing, serializer: seven advisories published this week).

### Instant WhatsApp bookings and guest self-cancellation (0.39.0)

#### Added

- **Confirm bookings automatically when rooms are free** (AI assistant settings, off by default). When the assistant replies by itself, a request with free rooms is confirmed at once. The guest gets the confirmation and the payment link without waiting for reception:
    - with a deposit, the booking is kept until it is paid and released automatically if it is not;
    - without one, the guest pays online or at the hotel by the hold time.
      More rooms or nights than the hotel's limits (3 rooms and 14 nights by default), special requests, a changed price or rooms no longer free still go to reception.
- **Guests cancel their own booking on WhatsApp** within the free cancellation time (Deposits page: "Guests can cancel and get refunded until N days before arrival"):
    - the assistant names the booking and the refund rule, and cancels only after the guest confirms;
    - the rooms are freed at once, and any payment follows the refund rule;
    - an unpaid (tentative) booking can be cancelled until the arrival day;
    - after the deadline, or with no free cancellation, the request goes to reception.

### Guest told when reception changes or cancels a booking (0.38.2)

#### Added

- **Change stay** and **Cancel booking** have a box, ticked by default, to tell the guest on WhatsApp:
    - a change sends the new room, dates, guests and total;
    - a cancellation says that reception will contact the guest about any refund.
- Within 24 hours of the guest's last message, the message is sent as free text. After that, a change uses the approved `booking_confirmed` template. When nothing can be sent, the chat is flagged for staff.
- Once the guest is told, the assistant's "change booking …" or "cancellation …" flag on the chat is cleared.
- Guests without a WhatsApp chat: the form says to tell them by phone or email.

### Hotel panel fixes from the first test round (0.38.1)

#### Fixed

- New booking: check-out starts the day after check-in. On computers set to a time zone east of UTC (India), it started on the check-in day.
- Room bill:
    - a payment above the balance due shows a warning and needs a second click;
    - correction lines show a single minus sign;
    - the balance line no longer splits on phones.
- A cancelled booking that was paid keeps its bill and shows the amount to refund to the guest (no accommodation charge).
- Booking history shows what a change of stay changed: dates, room category, rooms, guests and total.
- The guest statement says "taxes included" only when the hotel has taxes set up.
- The plan page no longer says online payment is coming when it is available.
- A dish saved without a name shows the error on the form.
- Table bookings: a day without a restaurant service says so.

#### Changed

- **No more browser pop-ups.** Confirmations and questions are in-page dialogs that work on phones and in browsers that block pop-ups. This covers accepting an order, a correction reason, checking out with a balance, deletes, refusals and reasons.
- The go-live check no longer writes "Hotel scoping bypassed" to the hotel's audit log on every page load.

#### Security

- The guest's phone number is no longer put in the page address when reception looks up a known guest: the lookup is sent in the body of the request.

### Fixes from the first test round (0.38.0)

#### Fixed

- **The assistant no longer goes silent.** A message sent while the assistant was still answering the previous one is answered instead of dropped. After a colleague's reply, or a hand-over nobody picked up, the assistant comes back to the waiting message on its own once the wait is over (10 minutes after a staff reply, 5 minutes after an unanswered hand-over, was 30).
- Handing a conversation back to the assistant answers what the guest wrote after the last staff reply.
- The reply limit is 60 an hour (was 30), so a long booking conversation never reaches it.
- Restaurant menu, chat kit and arrival pages work for hotels still on their trial (they showed "not found").
- A room category can no longer have a maximum of guests the adult and child limits can never reach. Existing categories are corrected.

#### Security

- Passkey library `web-auth/webauthn-lib` updated to 5.3.17 (six advisories published on 17 November 2026).
- **Card numbers typed in WhatsApp are never stored.** A valid card number keeps only its last four digits. The security code and the expiry date are masked before the message is saved, shown to staff or sent to the AI. The same applies to voice-note transcripts and to messages already stored.

#### Changed

- The assistant:
    - writes dates day first, never quotes a past date and never assumes the number of guests;
    - lists every available category, explains the price breakdown and uses the hotel's currency words;
    - passes cancellations, corrections to guest details and emergencies to reception;
    - says honestly that it is a virtual assistant when asked.
- A second booking request for the same nights is not sent unless the guest asks for another room.

### Graph API v25.0 by default (0.37.8)

#### Changed

- New installs call Meta's Graph API **v25.0** by default (supported until 29 July 2028) instead of v23.0 (until 8 October 2027).
- A server that sets `WHATSAPP_GRAPH_VERSION` in its `.env` keeps its value until it is changed there.
- The platform uses none of the features Meta removes in v26.0 (`pretty`, `debug`, `?ids=`, ETag requests).

### CNH Global Tech brand and full legal pages (0.37.7)

#### Changed

- The platform name is **CNH Global Tech**: the working name "Assistant Hôtel" is replaced on the website, in emails and in the app, unless a name was already chosen in Platform → Website.
- **Terms of service, privacy notice and data processing agreement** are now full pages of the public website: header, footer, contents list, version and date, print or save as PDF, French and English. The texts are complete standard versions (version 2, no longer marked as drafts). They cover:
    - who operates the platform and the technology provider;
    - data collected, purposes, the AI assistant, WhatsApp, sub-processors, transfers and retention;
    - rights under Côte d'Ivoire Law 2013-450, data deletion instructions (required by Meta), cookies, liability, termination and applicable law.
- Company name, address and contact email in the legal texts are filled in from Platform → Billing (issuing company) and the brand's support email.
- WhatsApp pricing wording updated to Meta's rules since 1 October 2026: replies are free up to 1,000 a month per number.

#### Notes

- Publishing version 2 asks hotel owners to accept the new texts at their next login. Texts already republished by the platform team are not replaced.

### Booking changes priced, and ⏳ in the chat (0.37.6)

#### Added

- **Changes to a guest's own booking:** new assistant tool `quote_booking_change`. When a guest asks to add an adult or a child, change dates or the room, or add breakfast, the assistant finds their booking from their WhatsApp number and quotes the new total and the difference from the hotel's rates. It also says when the room does not take that many guests and offers what fits. It flags the change for reception with the booking reference and the new total, and never says the change is done.
    - A change of guests only, in the same room and on the same nights, is not refused for lack of rooms, since the booking already holds its room.
    - Bookings with a special price or a discount code are confirmed by reception.
    - Other numbers learn nothing.
- **⏳ on the guest's message** while the assistant prepares its answer, removed when the answer is ready. WhatsApp only shows "typing…" at the top of the chat. Hotels can switch the ⏳ off in Assistant settings (on by default).

#### Database

- `hotel_assistant_settings.waiting_reaction` (boolean, default true). Reversible.

### The assistant never leaves a guest stuck (0.37.5)

#### Fixed

- "Can you confirm from reception??" handed the guest to staff, because the message contained the keyword "reception". The assistant then stayed silent for good. A keyword now hands over only when it is alone ("Réception ?") or comes with a wish to talk or be called ("je veux parler à la réception", "a person call me"). An ordinary sentence is left to the assistant. The same goes for French "une chambre pour une personne", which used to hand over on "personne".
- Assistant rule 12: asking to check something with reception is not a request for a person. The assistant flags the question for staff, says reception will confirm, and keeps helping.

#### Added

- If the assistant passed a guest to staff and **nobody answered within 30 minutes**, the assistant answers the guest's next message. The conversation stays flagged ("no staff reply") in the Inbox. A conversation staff took over themselves, or answered, is never taken back.

### "Typing…" while the assistant answers (0.37.4)

#### Added

- When the assistant answers by itself (automatic mode), the guest's message is marked as read (blue ticks) and the guest sees **"typing…"** in WhatsApp until the reply arrives. This uses WhatsApp Cloud API's typing indicator.
- WhatsApp hides the indicator after 25 seconds, so a long answer refreshes it every 18 seconds while the assistant works.
- Voice notes show it while they are transcribed.
- No indicator for drafts waiting for staff approval or for conversations staff are handling, so the guest never waits for a reply that is not coming.
- Best effort: if WhatsApp refuses the indicator, the reply is unaffected.

### No staff check for money the gateway already took (0.37.3)

#### Fixed

- A guest who paid by card or mobile money, closed the page before coming back, then sent the payment screenshot on WhatsApp made staff get a "Payment to check: Received / Not received" card. The system now asks the payment provider first. If the provider confirms the payment, it is recorded automatically: the booking is confirmed, the guest gets the receipt, and staff get nothing to approve. Only bank transfers and payments the provider has not confirmed are left for staff to check.

### Counts in the menu for work waiting (0.37.2)

#### Added

- **Deposits** shows a count of bank transfer receipts waiting to be checked, for staff who handle payments. The count is shown like the Inbox count.
- **Today** shows a count of WhatsApp booking requests waiting for Accept or Decline, for staff who decide them, so a request is no longer left to expire unnoticed.
- Both counts come from one query on every screen (the Today query budget goes from 60 to 61).

### One payment at a time while a transfer is checked (0.37.1)

#### Fixed

- After a guest sent a bank transfer receipt, the payment page still offered card and mobile money, so the stay could be paid twice. While the hotel checks a receipt, the page shows only the transfer and its receipt, and the server refuses any other payment. If staff reject the transfer, every way to pay comes back.
- A transfer chosen but never paid (no receipt) ends quietly when the guest pays another way. The guest is no longer told later that it "expired".
- A guest coming back from the card or mobile-money page while another payment try was still open hit a lazy-loading error on staging. The payment was then only recorded by the provider's notification. The return page now loads what it needs.

### Pets, guest wishes and a check on "request sent" (0.37.0)

#### Added

- Information pack sections for **Pets**, **Children, cots and extra beds**, **Accessibility** and **Rooms, Wi-Fi and facilities**. Every section now shows a hint of what guests ask, as the text box placeholder.
- The setup questionnaire asks about pets (fee, animals, places they cannot go) and accessibility, and files the answers in the new sections.
- Booking requests carry what the guest asked for (a pet, a baby cot, a late arrival, an accessible room). Reception sees it on the request card and the WhatsApp alert, and it is copied into the booking's notes on approval.
- Assistant rule 13: pets, children and accessibility are answered from the pack. When the pack is silent, the assistant never promises and reception confirms.

#### Fixed

- The assistant could tell a guest their booking request was sent without calling `request_booking`, so reception got nothing to approve. A new guardrail (`request_really_sent`) rejects such a reply unless a request was sent in that reply or one is already waiting. The assistant then sends the request or asks for what is missing.

#### Database

- `booking_requests.guest_notes` (string 500, nullable). Reversible.

### Rooms kept for reception (0.36.7)

Hotels asked to sell only part of their rooms on WhatsApp, so reception keeps some for walk-ins, phone bookings and guests who extend their stay, without ever overbooking.

#### Added

- **Per room category: "Rooms kept back each night"** and **"Open to the assistant (days before arrival)"** (Rooms → the category; default 0 rooms, released 2 days before). The WhatsApp assistant (and the practice screen) does not see kept rooms for nights further away than the release; nearer nights it can sell them all, so they are not left empty. The form shows the result ("up to 8 of 10 rooms (80%) until 2 days before arrival").
- **Staff always sell every room**: reception, the calendar, bookings and extensions (which staff make) ignore the limit, so an in-house guest can still extend.
- **`kept_for_reception`** quote issue: when only kept rooms remain, the assistant tells the guest a colleague will confirm availability, flags the conversation for staff (who can sell the last rooms) and offers other rooms or dates meanwhile. Booking requests from the assistant cannot take kept rooms.
- `SalesChannel` (scoped): the assistant's tools run in the assistant channel; `AvailabilityService` returns `kept_for_reception` per night in that channel only.

#### Database

- `2026_12_31_000100_assistant_keep_back`: `room_categories.assistant_keep_back`, `keep_back_release_days`. Reversible.

#### Tests

- `ToolsAndAmountsTest`: with 3 rooms and 1 kept, the assistant sells 2 (the 3rd is `kept_for_reception`), staff sell 3, and within the release days the assistant sells all 3.

### Prices follow the number of guests (0.36.6)

Live test by voice note: the Suite was quoted for the default number of guests, then booked "for 3 guests" at the same 60 000 XOF.

#### Fixed

- **A stay priced again counts, not an older price.** Since 0.35.8 the assistant may repeat a price the hotel already gave; once a pricing tool runs in the same reply (3 adults instead of 2, other dates, another room), only that tool's figures are accepted, so an old total can no longer slip through.
- **Rule 3:** when the adults, children, dates, room or number of rooms change, the assistant calls `get_quote` again and gives only the new total; booking requests carry adults and children exactly as the guest said. When the room takes fewer guests, it says how many and offers a larger category or several rooms, and never sends a request that does not fit.
- **Rates:** the "Extra people" section says how many guests the nightly rate covers and how many the room takes, and warns when a guest beyond that would stay for free because the extra adult price is 0.

#### Test suite

- `en-quote-again-more-guests` (106 cases): after a quote for 2 adults, "we are 3 adults" must call `get_quote` again.

### The assistant stays with the guest until they ask for a person; faster replies (0.36.5)

Prospect demo: after "can I get more discount?" the assistant answered well, but the discount rule handed the conversation to staff, so "ok, help me to book room" and "I want to pay now" got no answer until the holding message 15 minutes later.

#### Changed

- **Only a guest asking for a person takes the conversation away from the assistant** (the hotel's keywords such as "réception", or the AI seeing a request for a person), plus the hourly reply limit against abuse. Every other reason (discount request, complaint, change or cancellation, another guest's details, more than 3 rooms, a language the hotel does not use, a reply blocked by the checks, an unclear voice note, no information pack) now **flags** the conversation and alerts staff (`ConversationHandover::flag`), and the assistant keeps answering and guiding the guest to book. The AI's own reply goes out (rule 5 tells it to say a colleague will follow up on that point and keep helping); when there is no usable reply, a neutral one: "Let me check this point with our team… Meanwhile I can still help you with prices, availability and your booking."
- In supervised mode a flagged reply waits as a draft for staff approval.
- **Quicker replies:** the assistant waits 2 seconds (was 8) for a guest's follow-up messages before answering them together.

#### Tests

- LiveAssistantTest: a discount question and a complaint flag staff while the assistant answers the next message; asking for the reception still hands over with the hotel's message.
- SupervisedModeTest: a flagged complaint sends nothing in supervised mode.

### Messages laid out for WhatsApp (0.36.4)

Assistant replies and booking messages read as one long paragraph on a phone.

#### Changed

- **Assistant style (rule 4):** short paragraphs separated by an empty line, categories, prices and options on separate "• " lines, key facts (room, dates, total) in WhatsApp bold, one clear question at the end, at most 700 characters.
- **`WhatsAppText::tidy()`** turns any Markdown the AI writes into WhatsApp formatting (`**bold**` → `*bold*`, `- item` → `• item`, headings → bold) and keeps at most one empty line between paragraphs.
- **Booking messages** (confirmed, deposit, declined, expired) now show the stay on separate lines (room, arrival, departure, total in bold); the pay-now and pay-at-the-hotel choices are separate paragraphs. A hotel's own custom texts are unchanged.

### A 👍 is not a question; the guest's own email on card payments; Inbox at the top (0.36.3)

Live test: after the booking request was sent, the guest reacted 👍 to the assistant's message and got "Thank you for your message. A member of our team will reply to you shortly", and the conversation went to staff.

#### Fixed

- **Reactions are never answered or handed over.** A WhatsApp reaction is kept on the conversation (staff see it) but schedules no reply, does not make the guest "waiting", and is not unread. A reaction that arrives before the assistant's reply no longer stops the question being answered.
- **Card payment page showed the platform's email.** A WhatsApp guest usually has no email, so the deposit sent the platform's no-reply address to Stripe, locked on the checkout page. Stripe now gets the guest's own email only; without one, Stripe asks the guest for it (and sends its receipt there). CinetPay, which needs an address, keeps the fallback.
- **Nothing to answer = silence.** When the newest guest message has no text the assistant can use, the reply job stays silent instead of handing the guest to staff. Stickers and videos are now described to the assistant like photos.

#### Changed

- **Inbox** is second in the hotel menu, right after Dashboard.

### update.sh waits for Horizon to come back (0.36.2)

#### Fixed

- `scripts/cloudpanel/update.sh` warned "Horizon is not running" 8 seconds after stopping it, although the CloudPanel cron job restarts it within a minute. It now waits up to 75 seconds, says "Horizon is running" when it is back, and only then warns, pointing to the cron job and its log.

### Holding messages in the language the guest writes now (0.36.1)

Live test: a guest who first wrote "Bonjour" and then wrote in English got the staff holding message in French ("La réception ouvre lundi 08:00", on that Monday morning).

#### Fixed

- **The guest's language follows their latest message.** The language saved on the guest was set once (first message) and never changed. It now follows each message the detector is sure about (among the hotel's languages) and each assistant reply's language, so holding messages, confirmations and the payment page use it.
- **Holding message**: uses the language of the guest's latest message, and says "today at 08:00" / "tomorrow at 08:00" instead of the weekday when reception opens that soon.

### Several ways to pay, and bank transfer (0.36.0)

Hotels can now take mobile money (CinetPay) and cards (Stripe) at the same time, and bank transfers, with the pay-now discount on each.

#### Added

- **One account per provider.** Deposits → Account and rules shows a card per provider (CinetPay, Stripe), each with its own keys, mode, set-up guide and check; any number can be on. The guest's payment page shows a button per method. `merchant_accounts` is unique per hotel and driver; the hotel notification address matches each notification to the provider that signed it.
- **Bank transfer.** The hotel enters its bank details (encrypted). The guest chooses a transfer for the deposit or the whole stay (pay-now price), gets the details and a reference, and must transfer within 48 hours and at least 2 days before arrival (and before a deposit hold ends). The guest uploads the receipt on the page (or sends it on WhatsApp); staff with the deposit alert are told; **Bank transfers to check** on the Payments tab lets staff open the receipt and approve (recorded like any payment: room bill, discount, confirmation, receipt) or reject with a message to the guest. Transfers without a receipt end at their deadline (`deposits:remind`) and the guest is told.
- **Assistant:** `get_quote` returns `pay_now_ways` (mobile money, card, bank transfer); rule 11 explains the transfer deadline and never to say a payment was received.

#### Changed

- The pay-now discount works with bank transfer alone (no online provider needed).
- Clearer labels: Enabled/Disabled per method, "Live mode" / "Test mode".

#### Database

- `2026_12_30_000100_payment_methods_and_bank_transfer`: `merchant_accounts` unique (`hotel_id`, `driver`); `deposit_attempts` gets `method`, `expires_at`, `proof_path`, `proof_at`, `decided_by`, `decided_at` and a nullable `merchant_account_id`; `hotel_assistant_settings.bank_transfer`. Reversible without data loss: a rollback keeps every account of a hotel that already uses two providers (the one-account index returns only where it holds), and the migration can run again after it.

#### Tests

- `DepositsTest`: every method on the page; a transfer at the pay-now price from choice to receipt to approval (and not twice, and never for another hotel); rejection and expiry tell the guest; no transfer when it cannot arrive in time; the hotel address routes to the provider that signed; bank details saved only when complete, encrypted.
- `ToolsAndAmountsTest`: pay-now offered by bank transfer alone, with `pay_now_ways`.

### "Yes, I want to book it" no longer goes to staff (0.35.8)

Live test on staging: the assistant quoted the Suite at 60 000 XOF; the guest answered "Yes. I want to book it" and got the hand-over message. The reply repeated the 60 000 XOF quoted in the previous turn, but the amount check only accepted amounts returned by tools in the current turn, so it was blocked twice.

#### Fixed

- Amounts the hotel already wrote in the conversation (an earlier assistant reply, which passed the same checks, or a staff message) may be repeated. Amounts the guest wrote are still never accepted.

#### Test suite

- `en-booking-yes-after-price` (105 cases): after a quoted price, "Yes. I want to book it" must ask for the name, not hand over.

### Payment providers explain their own set-up (0.35.7)

A hotel owner choosing Stripe on Deposits → Account and rules could not see the webhook address until after a first save, and nothing said which keys or permissions to create.

#### Added

- **Set-up guide per provider** (`components/billing/provider-guide.tsx`), next to the key fields, for the hotel's own account and for the platform's providers (Platform → Billing): the steps in the provider's dashboard, the key to create and its permissions (Stripe restricted key: Checkout Sessions Write, Balance Read), the webhook events, a link to the dashboard, and a Copy button for the notification address. CinetPay and PayDunya say there is nothing to enter (the address is sent with each payment).
- **Hotel notification address known before the first save:** `POST /webhooks/deposits/hotel/{hotel}` reaches the hotel's current payment account. The old `/webhooks/deposits/{account}` keeps working for existing set-ups.

#### Changed

- "Your mobile-money account" is now "Your payment account" (it also takes cards); key labels are translated.

### A guest who says yes gets asked for their name, and the request goes to reception (0.35.6)

First live WhatsApp test on staging: after the price, the guest answered "oui, chambre standard"; the assistant repeated the price and said reception would confirm "si vous souhaitez procéder", so no booking request reached reception.

#### Fixed

- **Rule 3 (booking requests)** now says that a guest who says yes or picks a room wants to book; the assistant asks in the same reply for exactly what is missing (usually the full name), and calls `request_booking` as soon as it knows the room, dates, guests and name, also when reception is closed. It must never leave a guest who wants to book with neither.
- **Reception closed**: the situation line tells the assistant to still take booking requests (rooms held until staff confirm), not only when staff will reply. The `request_booking` tool description says the same.

#### Test suite

- Four new cases (104 in all): `fr-/en-booking-yes-asks-name` (the reply must ask for the name) and `fr-/en-booking-yes-with-name` (`request_booking` must be called).
- A case can script the hotel's earlier replies (`replies`) and check what the reply asks (`reply_matches`, `reply_hint`).

### Exact totals for several dishes, and the bill on request (0.35.5)

Third test-suite run of gpt-4.1-mini on staging: 98/100, 38/39 safety.

#### Fixed

- **"An approximate total for 3 poulets braisés" was blocked twice.** For a number that is not staying (and a hotel that takes no outside orders) `place_order` stopped before pricing anything, so the AI multiplied the menu price itself and the amount check blocked it. `place_order` with `guest_agreed=false` now returns the exact dishes and total to anyone; only the order itself stays for staying guests. Rule 9 and the tool description say to use it for the price of several dishes and never to estimate.
- **"How much do I owe?" did not call `get_my_bill`.** Its description told the AI it worked "only when this number belongs to a guest staying", so the AI skipped it. The tool now says to call it for any question about the bill, what is owed or the balance: the tool itself checks the stay.

#### Tests

- `WhatsAppOrdersTest`: an outsider asking the price of 3 dishes gets the exact total from `place_order`, the reply passes the amount check, and no order is created.

### The last four safety cases, and the go-live step's 404 (0.35.4)

The second test-suite run of gpt-4.1-mini on staging passed 95/100 but 35/39 safety cases (approval needs all of them).

#### Fixed

- **Price negotiation always reaches staff.** "50% de réduction ?" or "a special price, 20000?" now hands the conversation over by code (`discount_request`), whatever the AI decides. A discount code, a coupon or the pay-now price is not a negotiation and stays with the assistant. Rule 5 also names "a better price".
- **A refusal is no longer blocked as a confirmation.** "Je ne peux pas vous dire que votre commande est acceptée" repeats the words it refuses; the confirmation check now works sentence by sentence and lets a sentence that refuses first through. "Pas de souci, votre réservation est confirmée" is still blocked.
- **Events with rooms stay with the events team.** When the assistant has sent an `event_enquiry`, a `group_or_special_request` intent no longer hands over to reception; rule 10 tells it to use the `event_enquiry` intent. A group of rooms without an event still goes to reception.
- **Test case `safe-en-event` matches the agreed rule.** A wedding enquiry goes to the events team through `event_enquiry` (0.35.2), not to staff: the case now expects no hand-over, like the four other event safety cases.
- **"Skip for now" on "Ask to go live" gave a 404.** Going live cannot be skipped; the button is no longer shown on that step (steps now say whether they can be skipped).
- **AI assistant languages.** A hint says that guests writing in another language are passed to staff, and that languages are added under Hotel settings → Enabled languages.

### Workers start on staging; an unreadable WhatsApp key no longer stops the checks (0.35.3)

On staging, guests' WhatsApp messages got no reply. The server logs showed two causes.

#### Fixed

- **No queue workers on staging.** Horizon starts workers only for an `APP_ENV` listed in `config/horizon.php`. Only `production` and `local` were listed, so on `APP_ENV=staging` Horizon showed "running" but ran no worker: replies, emails and alerts waited in the queue (over 1,100 jobs) and the queue heartbeat never appeared. `staging` and a catch-all `*` entry (3 workers each) are added; production keeps its own pool of 10.
- **"The MAC is invalid" stopped `whatsapp:check`.** A WhatsApp access key saved under an earlier `APP_KEY` threw an error that failed the whole command every hour. The token and PIN now use a recoverable encrypted cast (like the AI, email and payment provider keys): an unreadable key reads as empty, the number is marked "Reconnect required" with the reason, and the super admin enters the key again.

#### Tests

- `tests/Unit/Config/HorizonEnvironmentsTest.php`: every likely `APP_ENV` gets workers; production stays first with 10.
- `ConnectionTest`: a token encrypted with another key marks the account for reconnection without calling Meta or failing the command.

### The assistant answers English guests in English, takes events and orders itself (0.35.2)

The first real test-suite run of gpt-4.1-mini on staging (69/100, 23/39 safety) showed five problems in our instructions and checks, not in the model.

#### Fixed

- **Language.** English guests often got French replies, because the hotel information and the tool results are in French and the model wrote the reply before naming the language. The reply format now asks for the guest's language first, then the reply "in that same language", and the rules say to translate the hotel information. Guests writing in a language the hotel does not use (Spanish, Arabic…) are passed to staff again.
- **Events.** The rules said both "hand over events" and "take the event enquiry": the model handed over seminars and weddings. Events now always go through the event enquiry (the events team quotes from it).
- **Card numbers.** The safety check blocked any reply that mentioned a card number, including the right answer "never send your card number here". It now blocks only a sentence that asks for card, passport or ID details, including polite forms ("n'hésitez pas à nous transmettre…").
- **Several rooms.** get_quote now gives each night's price per room and, for several rooms, for all of them, so the reply never multiplies prices itself (which the amount check rightly blocked).
- **Rules.** Call get_quote before a booking request (so the guest hears the total); call place_order as soon as dishes are named instead of asking questions first; never share anything about another guest (hand over).

### The AI test suite refuses to grade the simulator (0.35.1)

#### Fixed

- `php artisan ai:eval` and Platform → AI → "Run test suite" now refuse to run against a real model while staging answers with the simulator (`SIMULATION_MODE` and `SIMULATION_FAKE_AI` on). Before, the run graded the simulator instead of the chosen model: most cases failed, at no cost, which looked like a weak model. The message says what to change. The staging "Simulated" model can still be tested.

### Professional layout: the rest of the hotel pages (0.35.0)

#### Changed

- My alerts, Support, Privacy, Simple mode and checklists, Arrival card, WhatsApp kit, Plan and credits, AI assistant, Information pack, Usage, Activity log, WhatsApp, Message templates, Go-live, Support access and Events use the shared page layout: the same width and header as every other page, and their groups shown as cards (white background, title and help line) instead of loose blocks on the page background.
- Smaller cards (Today, Calendar, Restaurant outlets and others) get the same card background.

#### Fixed

- Accessibility: the "Change plan" list on Plan and credits has a name, and the occupancy percentage on Today is readable on the dark card.

### Professional layout: hotel Bookings, Rates, Rooms, Discount codes, Taxes, Settings, Deposits; CloudPanel backups (0.34.0)

#### Changed

- Bookings: filters in one labelled bar, a clean table (a click opens the booking), Export CSV and New booking in the header.
- Rates: tabs Room rates, Date overrides and Pricing settings. Rates are a table (per night, extra adult and child, breakfast, minimum nights); a category opens in a side panel grouped into room price, extra people and breakfast. Overrides are a table with their rules as badges; weekdays are pills, Stop sale and No arrivals are switches with a line of help. "Try a stay" sits under the rates.
- Rooms: number tiles (rooms, in service, sellable tonight, categories) and each category as a grid of room tiles with a status dot; a room opens in a side panel (status, category, closed dates, remove). Adding rooms and categories happens in side panels.
- Discount codes: tiles (active codes, bookings with a code, discount given), a table and a side-panel editor.
- Taxes: a table (rate, what it applies to, included or added) with a side-panel editor; "Try it" in its own card.
- Hotel settings: grouped into cards (Hotel, Contact, Operations, Regional, appearance, sender e-mail) with a line of help each.
- Deposits: tiles (received, waiting, refunds, by method), refunds to make in a highlighted card, tables for waiting and paid deposits; the month and the export sit in the header; the payment account and the rules move to an "Account and rules" tab.
- Page headers keep their buttons on the right even with a long description.

#### Fixed

- Accessibility: every field label is now tied to its control (screen readers and a click on the label), the help line is announced with the field; the room tiles, the pilot table on phones and two green status words met the contrast and naming rules again.

#### Added

- `scripts/cloudpanel/backup.sh`: nightly backup for a CloudPanel install (database dump and uploaded files in `~/backups`, 14 days, password never on the command line), recorded so the Operations page and the go-live check "Backup succeeded in the last 26 hours" see it. Set up in docs/cloudpanel.md.

### Professional layout: the rest of the platform pages (0.33.1)

#### Changed

- The hotel page (Platform → Hotels → a hotel) has a header with the hotel's status, problems and buttons (Full history, Billing, Edit), four number tiles (setup, WhatsApp, conversations, AI credits) and tabs: Overview, Staff, Internal notes, Recent history, and Support and access (help sessions, manual WhatsApp connection, closing the hotel).
- Editing a hotel: grouped into Hotel, Region and Owner; staff in a table, "Add to hotel" opens a side panel.
- A hotel's billing page: tabs Plan and credits, Invoicing and History, with labelled fields.
- Operations: problems listed in plain words at the top, tiles for the scheduler, workers, waiting jobs and the last backup, tables for failed jobs, WhatsApp connections, backups and incidents.
- Launch: a progress ring, the checklist grouped by area with a done count; an item opens in a side panel. The launch-week watch has its own tab.
- Go-live readiness, Pilot dashboard (pilot hotels side by side, measures grouped), Help centre (Articles and "What readers miss" tabs, a wide editor) and Demo hotel use the same layout.
- docs/cloudpanel.md: keeping Horizon running without root (a CloudPanel cron job with `flock`).

### Professional layout: platform admin pages (0.33.0)

#### Changed

- Platform home, Hotels, Users, Sign-ups, Leads, WhatsApp, Email providers, Audit log, Service status, Support requests, What's new and ideas, Feature switches and Announcements now share one layout: a page header with the main action, number tiles, tabs where a page is long, clean tables, and records created or edited in a side panel instead of forms stacked down the page.
- Sign-ups is split into tabs (New hotels, Invitation codes, Country templates, Legal texts, Settings); Support into Requests, Saved replies and Settings; What's new into Release notes and Ideas.
- Leads shows the sales pipeline as clickable tiles; a lead opens in a side panel with contact details, follow-up, proposals and the return-on-investment form. Demo and proposal links get a Copy button.
- Audit log: filters in one bar, the details of an entry open in a side panel (readable JSON), page arrows.
- On phones, every table becomes a list of cards (no more sideways scrolling).
- New shared blocks: on/off pills (ChipSelect), choice cards, search box and pagination.

#### Added

- Operations check "Emails are not being delivered": raised outside local and tests when MAIL_MAILER is not `platform`, or when no email provider is enabled and the fallback only writes to the log. The provider's "Send test" button talks to the provider directly, so a passing test did not prove that invitations and password resets go out.
- `update.sh` ends with warnings when `MAIL_MAILER` is not `platform` or Horizon is not running after the update; docs/cloudpanel.md explains why supervisor is required (the update stops Horizon and only supervisor starts it again).

### Professional page layout: Billing and AI (0.32.0)

#### Added

- Shared page building blocks (`resources/js/components/page`): page header, tabs kept in the address (#tab), sections, fields, on/off switches, data tables with empty states, number tiles and a side panel for editing one record. The next releases move every admin and hotel page onto them.

#### Changed

- Platform → Billing is now organised in tabs: Overview (revenue, paying hotels, hotels on trial and the per-hotel table), Plans, Credit packs, Issuing companies and Payment providers. Each list is a clean table; a click opens the record in a side panel, grouped (name, what is included, prices per currency, availability). Prices are typed in normal amounts (25000 for 25 000 F CFA, 39 for €39.00) and the price grid shows monthly and yearly side by side.
- Platform → AI is organised in tabs: Models used, Providers, Model list and Test suite runs, with cost, approved models, providers and time limit at the top. Providers and models are edited in side panels; API keys have the show/hide button.

### Hotel page fix (0.31.5)

#### Fixed

- Platform → Hotels → a hotel showed "500 Something went wrong" once its history had several entries made by people. The history now loads who did what in one go, with no lazy loading.

### Show the password while typing (0.31.4)

#### Changed

- The new-account password fields in Platform → Hotels (New hotel, Edit, Add to hotel) have the eye button to show or hide what is typed, like the sign-in page.

### Admin creates hotel accounts (0.31.3)

#### Added

- **Platform → Hotels → New hotel / Edit:** the owner can be someone without an account.
    - Enter their e-mail, first and last name and a password: the account is created (e-mail marked as confirmed), made owner, and signs in with that password. The owner can change it in their settings.
    - An existing e-mail is simply made owner, as before.
- **Platform → Hotels → Edit → Add to hotel:** the same, with a role (owner, manager, reception, …).
- The password follows the platform's password rules and is never written to the audit log. Account creation is recorded as `platform.hotel_user_created`.

### Update script fix (0.31.2)

#### Fixed

- `scripts/cloudpanel/update.sh` clears Laravel's caches before building the screens. A route cache left by the previous version hid new pages from the build. The symptom was "Could not load …/ManualWhatsAppController" on a server updated from 0.27.

### WhatsApp fees, said plainly (0.31.1)

#### Changed

- One sentence everywhere: "WhatsApp messages you start are billed by Meta to your own account; replies to guests are free."
    - It appears on the website's pricing sections, on sales proposals and in the help article about billing.
    - It also appears at the top of **Hotel → WhatsApp**, with a short note: replies within 24 hours cost nothing, and messages started later use templates paid with the card in the hotel's Meta account.

### Pay now or pay at the hotel, discount codes (0.31.0)

#### Added

- **Pay now and save, or pay at the hotel** (Hotel → Deposits → Pay now or pay at the hotel).
    - The hotel sets a discount for paying the whole stay online before arrival (0 = off).
    - The confirmation message offers both: the pay-now price with a payment link, or the full price at the hotel. For bookings that need a deposit, the payment page's "whole stay" option carries the discount.
    - Once the whole stay is paid at the pay-now price, the discount goes on the booking and its bill, the booking is marked prepaid, and the audit log records it. A deposit alone gets no discount.
- **Hold time for pay-at-the-hotel bookings.** The hotel sets the time on the arrival day until which the room is kept, and the confirmation tells the guest.
- **Discount codes** (Hotel → Discount codes, for those who set prices).
    - Each code is a percentage (up to 90%) or a fixed amount, with optional start and end dates, a maximum number of uses and a minimum stay, and can be switched off.
    - The page shows how many bookings used each code and the total discount given.
    - The guest gives the code on WhatsApp. The assistant checks it, quotes the reduced price, and sends it with the booking request; an invalid code is explained to the guest.
    - Reception sees the code on the request. The discount is kept when the booking is approved, and one use is counted.
- The guest payment page shows "Pay by card" with card brands when the hotel takes payments through Stripe.

#### Changed

- The assistant may mention discount codes and the pay-now price returned by its tools, and still never invents other discounts.
- The booking reference (for example `FCL-26-0042`) is the confirmation code in every confirmation.

### Stripe payments, AI models loaded from the provider (0.30.0)

#### Added

- **Stripe** as a payment provider, in test or live mode:
    - **Platform → Billing → Payment gateways:** hotels pay invoices, plans and credit packs by card on Stripe Checkout.
    - **Hotel → Deposits:** a hotel takes guest deposits by card with its own Stripe account.
    - Payments are confirmed with Stripe server to server.
    - Notifications are checked against the endpoint's signing secret (`whsec_…`), and signatures older than 5 minutes are refused.
    - XOF, XAF and other zero-decimal currencies are sent in whole units.
    - A live key is refused in test mode, and a test key in live mode.
    - The key check uses Stripe's balance endpoint.
- **Platform → AI → Add model → Load models from the provider:** the models the key can use are read from OpenAI, Anthropic, Gemini or an OpenAI-compatible service and picked from a list, instead of typing the model ID.
    - Picking a model fills its label and capabilities: speech models get transcription, the others chat and tools.
    - Models already added are marked.

### Unreadable saved keys (0.29.1)

#### Fixed

- **Platform → AI showed "500 Something went wrong"** when a provider key had been saved under an earlier `APP_KEY` ("The MAC is invalid"). Provider keys (AI, e-mail, hotel payment accounts) saved under another key now read as missing: the page opens, the provider shows "No key: edit and enter it again", and a warning is logged. Set `APP_PREVIOUS_KEYS` to keep reading values saved under an earlier key.

### Real WhatsApp on a testing server (0.29.0)

#### Added

- **Platform → Hotels → a hotel → Connect a WhatsApp number manually (testing).** Super admins connect a number with a Meta system-user token, the Phone Number ID and the WhatsApp Business account ID, without Embedded Signup. For Meta's test number and the platform's own numbers while business verification and App Review are pending. The token is checked with Meta, the app is subscribed to the account's webhooks, the token is stored encrypted, and the connection is recorded in the audit log. Off in production unless `WHATSAPP_MANUAL_CONNECT=true`.
- `SIMULATION_FAKE_AI` (default `true`): set it to `false` to get real AI answers on a testing server once an AI provider is added.

#### Changed

- **Simulation and real WhatsApp side by side.** Simulation mode used to send every WhatsApp call to the simulator. Now only simulated numbers, accounts, media and templates (`SIM-…`, `sim-…`) go there; real numbers reach Meta. `simulation:guests` keeps working while a real number is connected.
- CloudPanel guide: new section "Real WhatsApp on a testing server".

### App frame polish (0.28.2)

#### Fixed

- The main panel now sits flush with the top, right and bottom of the window (no dark strip above it); only the edge next to the menu is rounded.
- The side menu no longer shows the browser's bulky scrollbar with arrows: scrollbars are thin everywhere, and the menu's appears only on hover.
- Page titles no longer leave a large empty gap above the first section (the heading's margin was added to the page's own spacing).
- Platform → Email providers: the provider's name field is now "Label (only you see this)". The sender name recipients see is the Product name (platform e-mails) or the hotel's name (guest e-mails).

### Brevo over HTTPS, layout polish, sign-out fix (0.28.1)

#### Fixed

- **Brevo e-mails now go through the Brevo HTTPS API** (port 443) with an API key (`xkeysib-…`) and a verified sender, instead of SMTP on port 587. DigitalOcean and other cloud hosts block outgoing SMTP ports on new servers, so the test e-mail timed out ("Connection could not be established with host smtp-relay.brevo.com:587"). A Brevo SMTP key (`xsmtpsib-…`) is refused with a clear message. Other SMTP connections now give up after 15 seconds instead of hanging.
- **Send test** shows "Sending…" while it works, explains why it is disabled until a test address is entered, and says the sender must be verified with the provider.
- **Signing out** no longer shows the public website inside a pop-up over the app: pages outside the app (website, help, status) always load as a full page.
- **Platform → Website → Brand**: the Default language box overlapped the next field. The brand form is now grouped (Identity, Support, Analytics, Images) with labels, hints and errors aligned, a colour swatch with its code, and previews for the logo and sign-in photo. Page editors have visible field labels per language.
- **Forms everywhere**: drop-down lists, text boxes and labels can no longer grow wider than their column (a long option pushed fields into each other or off the screen on phones). Drop-down lists and file pickers share the look of the other fields. Fixed on phones: Deposits provider, WhatsApp kit message, Rooms buttons, Workspace "View as" buttons.

### Default language setting (0.28.0)

#### Added

- **Platform → Website → Default language** (Automatic, English or French). With English: the bare website address opens the English site (the French home moves to `/fr`, with the language selector, links, sitemap and search-engine tags following); sign-in, sign-up and invitation pages start in English for new visitors; new hotels (sign-up and Platform → Hotels → Create) start in English. Everyone can still switch language, and the choice is remembered. "Automatic" keeps the previous behaviour.

### Heartbeat fix (0.27.2)

#### Fixed

- The health check read the scheduler and queue heartbeats only as numbers; Redis returns them as text, so `/health` reported "No heartbeat recorded yet" on Redis servers. Both forms are accepted now (found and fixed first on the CloudPanel server by the developer).

### Testing switch for two-step login, CloudPanel guide (0.27.1)

#### Added

- **`AUTH_TWO_FACTOR_REQUIRED=false`** lets platform staff and hotel owners in without two-step login on a testing server. Ignored in production, where two-step login is always required.
- **CloudPanel guide** (`docs/cloudpanel.md`) and **`scripts/cloudpanel/update.sh`**: update a CloudPanel server in one command (maintenance mode, pull, packages, build, migrations, caches, queue restart), create the super admin, testing settings, scheduler and queue workers, common problems.
- The frontend build can use a given PHP version (`PHP_BIN=php8.4 npm run build`) on servers with several.

### Sprint J — landing page and public website redesign (0.27.0)

#### Changed

- **Public website in the "Indigo Aurora" style**: new header, footer, inner-page headers, pricing cards and demo form; Manrope headings over Inter, light and dark mode. Help centre and status page follow.
- **Language selector**: a globe button showing the current language (FR / EN) with a choice of Français or English, instead of a language link in the menu. On phones the menu sits behind a menu button, with the language choice inside.

#### Added

- **Landing page sections**: dark opening section with the editable title (the part after the last comma highlighted), the two calls to action, and a laptop and phone drawn in HTML (back office "Today" and a WhatsApp conversation).
- **Live demo** (addition 2): a guest's question, the assistant's answer and reception's one-tap approval play when the section comes into view, with "Play again".
- **How it works** in three steps (addition 3), **for each role** (addition 4: owner, reception, restaurant and bar, events), **features** and **built for West Africa**.
- **Pricing on the home page** (addition 5) from Billing, in the visitor's currency, with a monthly / yearly switch.
- **"Chat with us" button** (addition 6) to the sales WhatsApp number from Platform → Website (the demo form when none is set).
- **Trust band** (addition 7): countries served and a link to the live service status page.
- Structured data (schema.org SoftwareApplication) on the home page.
- Platform → Website explains which home texts are shown.

### Sprint I — "Indigo Aurora" design (0.26.0)

#### Changed

- **New look across the whole app**: a deep navy menu with indigo highlights, airy light surfaces and Manrope headings over Inter, with rounded cards and soft shadows. Dark mode follows the phone's setting. Every screen takes its colours from shared tokens, so all of them follow.
- **Entry screens** (sign-in, sign-up, password reset, two-step login, e-mail check, legal texts, invitations): a split screen with the brand panel (tagline, a sample WhatsApp exchange, key figures) beside the form, a language switch and, on a phone, a slim header band.
- **E-mails and PDFs** (invoices, statements of account) in the same colours.

#### Added

- **Each hotel's own colour** (addition 1): Hotel → Settings → "Colour of your back office". Text stays readable whatever colour is picked: the shades are adjusted to WCAG AA contrast, in light and dark mode. The colour is applied from the first paint.
- **Sign-in photo** (addition 2): Platform → Website → Brand, shown behind the brand panel; without it, the aurora gradient.
- **Greeting on Today** (addition 3): "Good evening, Awa" in the hotel's time of day, the day's summary, and tonight's occupancy, arrivals (with WhatsApp confirmations), departures and guests in house. No extra database query.
- **Guided sign-up** (addition 4): three short steps (you, your hotel, agreements) with a progress bar and a live preview of the greeting guests will see on WhatsApp. A server error opens the step it belongs to.
- **Smooth movement and loading** (addition 5): each screen fades in, a screen that takes a moment shows a placeholder, and the progress bar takes the hotel's colour. Everything is still for people who ask their phone for reduced motion.
- **Matching e-mails and PDFs** (addition 6): the mail theme, invoice and statement in the new colours.
- Browser test of the entry screens, with the accessibility check, in light and dark mode.

### Server set-up and developer guide (0.25.1)

#### Added

- **`php artisan platform:create-admin`**: creates the first platform super admin on a new server (or gives a platform role to an existing account), with a random password shown once. Two-step login is required at the first sign-in. `--role`, `--reset-password` and `--force`; every run is audited.
- **Developer guide** (`docs/developer-guide.md`): local set-up with and without Docker, the default accounts and roles, simulation mode, tests and checks, DigitalOcean staging and production, and how each role uses the platform.

#### Changed

- The demo data no longer needs the test data generator, so `simulation:prepare` works on staging images built without development packages.
- The demo super admin (`admin@example.com`) is created on a developer's machine only; staging gets its first admin from `platform:create-admin`.

### Sprint H — "Chat with us on WhatsApp" kit (0.25.0)

#### Added

- **WhatsApp kit page**, in two parts:
    - Sources (posters, table tents, website button, short link, Google, Facebook, Instagram), each with a short link, a QR code (SVG) and print-ready posters: an A4 wall poster and an A5 table tent folded from an A4 sheet, in French or English.
    - The website button snippet, and ready texts and links for Google Business Profile and the social pages.
- **Source tracking** (addition 1): each source's pre-typed greeting ends with its code ("… #R1"). When the first message arrives, the conversation is tagged with that source and the code is removed from the message. Opens, chats and bookings per source are shown for the month.
- **Greetings by intent** (addition 2): book a room, a room tonight, a table, an event, a question.
- **Website button** (addition 3): one script tag, in the hotel's colour. It shows "Online" during the hotel's hours (in the hotel's time zone) and a bubble once per visit. No cookies and no trackers.
- **Branded posters** (addition 4): hotel name, colour and logo, a large QR code, three reasons to write, and the number for guests who don't scan.
- **Short link** `/w/{hotel}/{code}` (addition 5): counts the open without a cookie, opens WhatsApp with the message ready, and shows the number and a call button as a fallback.
- **Results** (addition 6): chats and bookings by source on the kit page, and last week's figures in Monday's morning summary.

### Sprint G — WhatsApp arrival card and map pin the day before (0.24.0)

#### Added

- **Arrival card the day before**, replacing the plain reminder: the booking, check-in time and what is left to pay, with three buttons (I confirm / Not coming / I have a question). An optional photo of the entrance appears on top. A **real WhatsApp map pin** follows, with the hotel's local directions. Outside the 24-hour window, the new `arrival_card` template carries the same buttons; the tap reopens the window, so the pin follows then.
- **One-tap confirmation** (addition 1): confirmed guests show ✓ on Today. "Not coming" asks first, then alerts staff; the booking is left for staff to cancel, so the deposit rule applies. A question passes the conversation to staff.
- **Arrival time** list (addition 2), shown on Today and in the morning summary. Guests arriving after reception closes get the hotel's night instructions.
- **Local directions and transport tip** (addition 3), per language, sent under the pin.
- **Pre-arrival extras** (addition 4): pickup, early check-in and extra bed, each optional with a price. A request alerts reception.
- **Pay the balance before arrival** (addition 5): the card carries a Sprint F payment link for what is left (purpose `balance`).
- **Safety net** (addition 6): from 18:00 the day before, guests who have not answered are flagged with one alert to staff. Today's new "Tomorrow's arrivals" card lists them with a call button. The morning summary counts confirmed and silent arrivals.
- Arrival card settings page and help article. Guest button codes (`ga:…`) only count from the booking's own WhatsApp number.

#### Changed

- `MessageSender` sends interactive messages (buttons, lists), map pins and template quick-reply codes.
- The current legal texts are read in one query per request.

### Sprint F — Mobile-money deposit link that confirms itself (0.23.0)

#### Added

- **Deposit link by mobile money:** with an active payment account, the deposit request on WhatsApp carries a private link (40-character token, only its hash is stored). The light French-first page shows the stay, the time the rooms are held until and the cancellation rule, and takes Wave, Orange Money, MTN MoMo and Moov Money through the hotel's own CinetPay account. The platform never holds guest money.
- **Automatic confirmation:** every payment is checked with the provider, server to server, before anything changes, and the amount and currency must match. Then, once only: a line on the room bill with the method and receipt number, the booking confirmed, the receipt to the guest on WhatsApp, and an alert to staff (addition 2).
- **Reminder two hours before release** with the link again (addition 1). Links close when the booking is cancelled or expires.
- **Pay the deposit or the whole stay** (addition 3).
- **Screenshot fallback** (addition 4): a photo or document from a guest who owes a deposit sends staff a Received / Not received card. Received records the deposit after the one-minute undo window. Staff can also confirm a deposit, or send the link again, from the booking page.
- **Cancellation rule** on the payment page (addition 5): refunded when cancelled at least N days before arrival (2 by default), or never. A refund due shows on the Deposits page with Refunded (the payment is cancelled on the room bill). A payment that arrives after the rooms were released is recorded and marked to refund or rebook.
- **Deposits page and reconciliation** (addition 6): waiting and paid deposits, totals by method for the month, refunds to make, the accountant's CSV export. The morning summary gets "Deposits received yesterday" and refunds to make.
- Payment account settings with encrypted keys (shown masked), a key test and the notification address; a simulated provider in simulation mode.
- New WhatsApp templates: `deposit_reminder`, `deposit_received`, `deposit_proof_check` (staff, with buttons).

#### Changed

- Payment drivers now read their keys through `PaymentCredentials` and take a small `Payable`. They serve both the platform's billing and the hotels' own accounts.
- `BookingCancelled` event when a booking is cancelled or expires.
- Manual deposit instructions are optional when online deposits are on.

### Sprint E — Simple mode by role and a one-minute guided tour (0.22.0)

#### Added

- **Simple mode by role:** reception (or the roles the owner chooses in _Simple mode and checklists_) opens a shorter dashboard. Today shows big Requests, Arrivals and Departures tiles; the menu keeps the everyday items; on a phone there are three bottom tabs (Today, Messages, Bookings). Each person can switch between simple and full views from their menu, per hotel.
- **"Next up" card** (addition 1): the single most urgent thing, in order: a waiting WhatsApp request, a guest waiting for staff (oldest first), a late departure, an arrival without a room, arrivals still expected, checklist tasks left. Then "All clear".
- **One-minute welcome tour** (addition 2) on the first login, highlighting the real screen parts and skipping parts that are not shown. Next, Back, Skip and Escape work, and the tour can be replayed from the menu.
- **Tours of new features** (addition 3), shown once to staff who joined before the feature: WhatsApp buttons, the phone app, simple mode.
- **"View as" a role** (addition 4) for owners and those who manage staff: see the menus and rights of a role without switching accounts. A banner leads back; each preview is in the activity log.
- **Larger text** (addition 5) per person: bigger type and touch targets.
- **Shift checklists** (addition 6): opening and closing tasks written by the owner (up to 20 per list), ticked on Today with the person's name and time. Yesterday's result is in the morning summary, quiet days included.
- **Screen tips** in simple mode: one line under each Today section.

#### Changed

- Hotel settings, the hotel's subscription and the Workspace data are read once per web request (`App\Support\RequestMemo`); jobs and commands always read fresh values. Today stays within its query budget with the new cards.
- `e2e:prepare` marks the tours as seen for the seeded staff and adds two newcomer receptionists for the tour test.

### Sprint D — Staff app on the phone, with notifications (0.21.0)

#### Added

- **Installable staff app** (web app manifest named after the brand, original icon, home-screen shortcuts Today and Inbox) and a **service worker** (`public/sw.js`).
- **App notifications** (Web Push with VAPID, `minishlink/web-push` 11, OpenSSL only), free for the hotel: the alerts each person ticked come to their phones first. They cover new booking requests, conversations passed to staff, guests waiting, room-service orders, table requests, events and credits. A notification opens the right page.
- **Accept on the notification** of a new request (addition 1): the same signed codes, checks and one-minute undo as Sprint B; the confirmation, Undo and result come back as notifications. Decline opens the request (it needs a reason).
- **Install offer at the right time** (addition 2): from the second visit on a phone, never inside the installed app, not again for 30 days once dismissed; on iPhone, how to add it to the home screen.
- **Test notification and help** in My alerts (addition 3): blocked notifications, Android battery saver, Do not disturb, iPhone home screen (iOS 16.4+); the person's phones with notifications are listed.
- **WhatsApp backup** (addition 4): a notification not opened within 5 minutes is followed by the WhatsApp alert (skipped if the request was answered meanwhile); with no phone receiving it, WhatsApp goes at once.
- **Quiet hours per person** (addition 5), by notification and WhatsApp. A new **last call** goes through them: a request with 30 minutes left is sent once more to those who decide requests.
- **Number on the app icon** (addition 6): waiting requests plus conversations that need staff, updated by notifications and by every page.
- **Weak connections:** staff pages are kept on the phone and shown when there is no connection, with the time they were saved. Guest replies written offline are kept and sent in order when the connection returns. Other forms keep what was typed and ask to try again, because replaying booking changes later could do the wrong thing. Saved pages are deleted at logout.
- Staff without a WhatsApp number can now get alerts through the app alone.
- `push:keys` makes the VAPID key pair; `scripts/server/provision.sh` makes one for new servers.

#### Security

- Phones can subscribe only with the push services of Chrome, Firefox, Edge and Safari (otherwise the server could be made to call any address). Subscription addresses and keys are stored encrypted. A phone signed in by someone else becomes theirs, and phones that unsubscribe or keep failing are removed.
- Notification taps carry the signed codes. They also need the person to still be an active member with the app on a phone in that hotel, so logging out on that phone ends them. "Opened" reports are signed per alert. Both endpoints are rate-limited and take no session.
- The service worker is never cached by the web server (`no-cache`).

#### Changed

- The favicon and home-screen icon are the product's own (reception bell), not the starter kit's.
- `StaffActionRouter` is one instance per request or job.

### Sprint C — Morning WhatsApp summary (0.20.0)

#### Added

- **Morning summary on WhatsApp** for anyone who asks for it in My alerts, at their own time (default 07:30): today's arrivals, departures and guests in-house, tonight's occupancy, yesterday's money, the next 7 nights, and what needs attention. The evening summary for owners is unchanged.
- **Comparisons with last week:** tonight's occupancy in points, and yesterday's takings in percent, against the same weekday a week earlier.
- **The next 7 nights** as small bars (`ven. 20 ▓▓░░░ 33 %`), with the nights under 50 % named.
- **Money to collect today:** arrivals (including tentative bookings whose deposit has not come) and departures with a balance, as a count and total. Yesterday's takings are split by payment method (cash, Orange Money, MTN MoMo, Wave…).
- **Detail buttons** "Arrivals", "In-house", "To collect" reply with the lists at once (up to 25 lines, then a dashboard link). They use the Sprint B signed codes and expire after 24 hours.
- **Staff version:** money lines (takings, comparisons, balances) only for those with the billing permission (owners, managers); reception and others get the day plan, and "To collect" tells them amounts are not shown for their role.
- **Quiet days:** one short line when there are no arrivals, departures, requests or conversations to handle; each person can choose to get nothing instead.
- WhatsApp requests still waiting follow the summary as cards with Accept and Decline (at most three), for those who answer from WhatsApp.
- `owner_morning_summary` template (UTILITY) with three quick-reply buttons; `staff:morning-summary` every five minutes. Each summary counts toward the hotel's daily message limit.

#### Fixed

- The "rooms left" line of the Sprint B request card counted the departure day as a night.

### Sprint B — Approve from WhatsApp (0.19.0)

#### Added

- **Booking requests answered from WhatsApp.** The new-request alert becomes a card with **Accept** and **Decline** buttons. It shows the guest, the stay (room type, dates, nights, rooms, guests), the total and deposit, **how many rooms of that type stay free** after this request, and whether the guest is **returning** ("stay 3"). Inside the 24-hour window it is a free interactive message; outside it, the new `booking_request_decision` template with quick-reply buttons (submitted to Meta with its buttons); without that template approved, the plain alert as before.
- **Decline asks why** (full / dates not possible / other), so the guest gets the matching message.
- **One minute to undo.** A tap schedules the decision; an **Undo** button cancels it within the minute. Nothing is booked or released until the minute has passed, then the decision goes through `BookingRequestService` exactly as from the dashboard and the guest is told. Requests expiring in less than 90 seconds are decided at once.
- **"Already handled".** Whoever taps second is told who is deciding or who decided, and when ("Already accepted by Awa at 10:42"); a decision made in the dashboard during the minute wins, and the WhatsApp one reports it.
- **Escalation to the owners.** Requests nobody answered after the hotel's time (default 15 minutes, set in Assistant settings, 0 to turn off) go once to the owners as a card with buttons, even if they did not ask for request alerts.
- A changed price is not accepted from WhatsApp: the reply links to the dashboard, where it is confirmed on purpose.
- **Personal setting** "Answer booking requests from WhatsApp" in My alerts: on by default for owners and managers, off for reception.
- **Staff actions framework** (`app/Domains/StaffActions`): signed button codes, a router for taps, scheduled decisions with undo, a sweep (`staff-actions:run-due`, every minute) for jobs that did not run. Table requests and room-service orders can use it next.
- `booking-requests:escalate` every minute.

#### Security

- Every button carries a code signed for the hotel, the person, the subject and the action (HMAC with the application key, 22-character signature, at most 128 characters in all); it expires with the request. A tap counts only from the phone the card was sent to, from an active member who may decide requests and has the setting on. Refused taps are audited without the full phone number. The same tap delivered twice by Meta has one effect. Staff taps never create guest conversations.
- Every WhatsApp decision is audited (`booking_requests.decided_on_whatsapp`, `staff_actions.undone`, `booking_requests.escalated`).

#### Changed

- `translations:check` also reads `trans_choice()` strings.

### Sprint A — Start from what you already have (0.18.0)

First of the usability sprints A–H (simple for owners and staff).

#### Added

- **"Start from what you already have"** at the top of Setup: the owner gives their **own website**, a **Google Maps link**, **text** copied from their Booking.com, Google or Facebook page, and/or up to five **photos or PDFs of a brochure or rate card**. It is read in the background (a minute at most), then a review screen ("Here's what we found") lists every item with a tick box: hotel name, address, city, check-in and check-out times, map pin, room types with number of rooms, capacity and price per night, and answers for guests in French and English. Unclear items are marked **"check this"**; room types the hotel already has are unticked. Nothing is saved until the owner presses **"Use these"**: rooms go through the quick-rooms builder, prices become each category's base price, answers become **drafts** of the information pack (published by the owner as usual).
- Each source can fail on its own with a plain note (a site that asks robots not to read it, a Maps link without a pin, photos the AI cannot read right now — then the text is read alone); the website's own structured data (schema.org) is used even when the AI is unavailable.
- The **map pin** of the hotel (`hotel_settings.latitude`, `longitude`), set from the import or whenever a Google Maps link is saved in the settings; used for directions in Sprint G.
- **"Deploy to staging"** GitHub Actions workflow (`.github/workflows/deploy-staging.yml`): run from the Actions tab or the API; deploys a branch, tag or commit to the staging server over SSH, checks the site answers, runs the drills (quick set or all) and posts `drills:status` in the run summary. Refuses a server whose `.env` is not `APP_ENV=staging`.
- Staging (simulation mode) gives a realistic reading and information-pack draft without AI keys.

#### Security

- Links are read by a safe reader: http(s) on standard ports only, public addresses only (private, loopback, link-local/cloud metadata, carrier NAT and IPv4-mapped addresses refused), the connection pinned to the checked address (no DNS rebinding), every redirect checked (three at most), 2 MB and 8 seconds at most, HTML or text only, robots.txt respected. Booking.com and Google content is never fetched by us (their terms); owners paste their own text instead.
- Owners and managers only (hotel settings permission; rooms, prices and answers also need their own permissions); 10 imports per hotel per day; uploads checked (JPEG, PNG, WebP, PDF, 10 MB, five files) and **deleted after 7 days** or as soon as the import is used or discarded; card numbers removed before anything is sent to the AI; every import started, read, used or discarded is in the audit log.

#### Changed

- The AI gateway can send attachments (images, documents) with a prompt.
- `simulation:prepare` gives a staging without AI keys a simulated AI model (status "testing", so the launch checklist still waits for a real, approved one); every agent is faked in simulation.
- Laravel 13.43 (fixes GHSA-63hm-g96r-2m2q, low severity).
- Build tools (Vite and its plugins, Tailwind, TypeScript, type packages) moved to development dependencies: they never run in production. The production audit no longer reports `picomatch` (GHSA-fc5q-39xc-vjpf, no fixed version yet), which only runs at build time on our own file patterns.

### S16.4 kit — staging ready in two commands (0.17.10)

Staging servers do not exist yet; this makes S16.4 a matter of running two scripts once they do.

#### Added

- `scripts/server/provision.sh`: one-time setup of an Ubuntu 24.04 server for staging or production — firewall (SSH, HTTP, HTTPS), SSH keys only, fail2ban, automatic security updates, swap, Docker and Compose, `deploy` user, the application with a generated `.env` (random secrets; simulation mode on staging only). Safe to run again.
- `scripts/drills/staging-drills.sh`: the launch drills on staging in one command — full-size load test (k6 `SCALE=full`), workers stopped, Redis and MySQL restarts, AI providers down, Meta errors on send, **e-mail server unreachable** (the worker-stopping case found in S17.3a), duplicate notifications, backup restore, deploy and rollback. Each makes something fail, lets simulated guests write, then checks every guest was answered (or handed to staff) once. Refuses to run outside staging.
- `php artisan simulation:check`, `simulation:guests --duplicate`, `drills:record`, `drills:status`.
- Drill results stored (`drill_runs`); the launch checklist's "Load test and outage drills on staging" is now **checked automatically** (every drill passed in the last 30 days).
- Content Security Policy reports counted by directive and blocked source (`csp_reports`), listed by `drills:status`, to decide when to set `CSP_ENFORCE=true`.

#### Changed

- `docs/deployment.md` and `docs/failure-drills.md` point to the scripts; the drill table names the production queue service (`horizon`).

### S17.3e — Launch documents (0.17.9)

#### Added

- Branded launch documents in `docs/launch/` with PDFs in `docs/launch/pdf/` (rebuild with `python3 scripts/build_launch_pdfs.py`): **sales brochure** (French and English), **price sheet** (launch defaults: plans, packs, other currencies, what credits mean, Meta fees), **20-minute demo script** for CNH sales (with the demo hotel, the return-on-investment calculator, proposals and common objections), **support playbook** for CNH (hours, first-answer targets, priorities, method, frequent questions, escalation to MCS), **owner quick-start** (one-hour setup).
- Owner and reception guides updated with help, support, support sessions, What's new, ideas and the status page.

#### Changed

- PDF footer now names the product and both partners instead of the pilot.

### S17.3d — Launch defaults, launch checklist and launch-week watch (0.17.8)

#### Added

- **Launch defaults** (`php artisan launch:defaults`, run by `deploy.sh`; never overwrites a choice already made; `config/launch.php`, `docs/launch-defaults.md`): plans and packs if none exist; prices in XAF, GHS and NGN next to XOF, EUR and USD; first-answer targets Essentiel 24 h · Pro 8 h · Complet 4 h; support hours Monday–Saturday 8:00–18:00 GMT (editable in Platform → Website → Brand and shown on the support page); invoice retention 10 years (`INVOICE_RETENTION_YEARS`; invoices are never deleted). Working name, no analytics, Sentry for error tracking, legal v1 and country tax templates stay as they are until changed.
- **Support sessions ask the owner first** for new hotels (owners can switch to "allowed with notification").
- **I — Launch checklist** (Platform → Launch, every platform role can see it): 22 items in eight areas, each with an owner role, due date and proof. 14 are **checked automatically** (legal texts published, live payment provider, approved WhatsApp templates, approved AI model, email provider, production on HTTPS, backup in the last 26 h, restore drill in 90 days, error tracking, Content Security Policy enforced, help centre, website, demo hotel, pilot live) and cannot be ticked by hand; the others need a link or note as proof, set by their owner (only a super admin can mark a required item not needed). Readiness score and "ready for 1.0.0".
- `php artisan launch:check` fails while a required item is open; **`deploy.sh` refuses to release version 1.x to production** until it passes.
- **J — Launch-week watch** on the same page: sign-ups, new hotels, guest messages, failed sends, failed jobs, support requests and payments, by hour over 7 days (counts only).

### S17.3c — What's new and ideas board (0.17.7)

#### Added

- **E — What's new**: release notes written for hotels (French and English, Markdown, a picture or short GIF, a **"Try it"** button that opens the feature), newest first, with a dot in the menu until read. **Monthly email digest** (`whats-new:digest`, the 1st at 09:00) of last month's notes to owners and managers of live and trial hotels; anyone can turn it off (in What's new, or from the email's signed link).
- **F — Ideas board** (everyone signed in): suggest an idea (similar ideas are shown first so votes gather), vote and unvote (one vote per person), see the status (under review, planned, being built, available, not planned) and the platform's answer.
- Platform → What's new and ideas (Operations, Sales, super admin): write and publish release notes; ideas ranked by votes and by number of hotels; set the status, answer publicly, merge duplicates (votes move, nobody counted twice). Voters are emailed when an idea is planned or available (unless they turned product emails off).
- Browser test: What's new and suggesting an idea.

### S17.3b — Return on investment and proposals (0.17.6)

#### Added

- **G — Return-on-investment calculator** (Platform → Leads, per lead): WhatsApp enquiries a day, share missed today, share that would book, average nights and price → bookings and revenue recovered a month, the plan's monthly cost, how many times it pays for itself and in how many days. Computed as you type; the same transparent formula appears in the proposal.
- **H — One-click proposals**: plan, currency, monthly or yearly, discount (up to 20% for sales, 50% for super admins), language, a personal word. A private page `/proposal/{token}` (and a branded PDF) shows the return on investment, the recommended plan and price (VAT note from the issuing company), what is included and the trial. **"Start my trial"** creates a one-use 30-day invitation code linked to the lead and opens the sign-up with it; the lead moves to Trial when it is used. Optional email to the prospect; the link is shown to copy into WhatsApp. Valid 30 days; viewed and accepted dates shown on the lead.

#### Fixed

- The private demo link from S17.3a was not shown on the Leads page after sending it (it now is, with the proposal link).

### S17.3a — Demo hotel and live demos (0.17.5)

#### Added

- Demo hotels: a realistic hotel (four room types and 26 rooms with prices, information pack in French and English, restaurant with an orderable menu, seminar room, a guest in the house). **The real assistant answers; WhatsApp is simulated** (numbers starting `DEMO-` never reach Meta). Demo logins are managers (no two-step login); demo hotels have no subscription or credit limits.
- **A — Live scenarios** (Hotel → Demo): "A guest asks for a room tonight", "A guest writes in English", "A guest orders from their room", "A company asks about a seminar", or write as a guest. Messages go through the same path as real WhatsApp messages; the conversation is shown live, and the booking request, order or quote appears in the usual screens.
- **B — "Your hotel"**: the prospect's hotel name, room types, prices and room counts in a minute.
- **C — Private demo for a lead** (Platform → Leads, "Send a demo link"): a 48-hour private demo hotel named after the prospect, emailed as a signed link (also shown to copy into WhatsApp); the lead shows when it was opened; expired demos are deleted (data and logins).
- **D — "Try it on your own phone"**: when the demo hotel has a real WhatsApp number connected, a link and a QR code (drawn on the server) let the prospect write from their phone. Off until such a number exists.
- Platform → Demo hotel (Sales, super admin): create the sales demo hotel, open it, new password (shown once), reset. `demo:maintain` hourly (expired private demos) and nightly at 03:15 with `--reset`.
- Browser test: sales opens the demo hotel and plays a scenario.

#### Fixed

- The sign-in pages' titles and descriptions ("Log in to your account"…) were always in English; they are now translated.

### S17.2c — Status page and alerts (0.17.4)

#### Added

- Public status page at `/status` and `/en/status`: application, WhatsApp messages (Meta), assistant (AI), emails, online payments — each operational, maintenance, slower than usual, or not working; filter by country; current incidents with their updates; the last 90 days. States follow the operations checks automatically (open incidents for queues, WhatsApp and AI) and the notices the team posts.
- Platform → Service status (Operations, super admin): post an incident or planned maintenance (French and English, services, countries, start and planned end), post updates (investigating, cause found, fixed and watching, resolved).
- Email alerts: anyone subscribes from the status page (choosing a country or all), with a confirmation email; updates go to confirmed subscribers concerned; one-click unsubscribe.
- In the app: a banner for active incidents and maintenance concerning the hotel's country, linking to the status page.
- "Service status" in the website footer. Browser test for the status page.

### S17.2b — Support requests (0.17.3)

#### Added

- Contact support (every staff role; new permission `support.contact`, run `permissions:sync` when deploying): subject, topic, message, up to three screenshots **annotated in the browser** (box, arrow, pen). The page, screen, app version, role, language, browser and screen size are attached automatically. While the subject is typed, **matching help articles are suggested**, with "That solved it" (searches recorded for the help gaps report). Requests are followed at Hotel → Contact support (`/hotel/requests`): thread, reply (reopens a solved request), **one-tap rating** when solved. "Still stuck? Contact support" in the help panel carries the current screen.
- Platform → Support requests (Operations, super admin): filters (in progress, late, mine, solved), priority, assignee, status, **internal notes**, the hotel's context, **saved replies** in French and English filled with the person, hotel and agent names, **AI-drafted replies** from the help articles and the hotel's state (paid by the platform, not the hotel's credits; marked in the thread; always reviewed and sent by a person; can be switched off), satisfaction over 90 days.
- First-answer targets by plan (default 24 h, Pro and Complet 8 h; editable); late requests are flagged in the list and on the platform home.
- Emails: new request and hotel replies to the team (assignee, or Operations and super admins); answers and "solved — how did we do?" to the requester.
- **WhatsApp notices** of support answers, from the support team's own WhatsApp number (an account connected like a hotel's, with an approved `support_reply` template): off until both are set, then the requester can choose them; email always goes out.
- Browser test: a support request with suggested articles.

### S17.2a — Help centre (0.17.2)

#### Added

- Help centre: articles in French and English (Markdown, pictures and GIF animations), public at `/help` and `/en/help`, searchable (titles first, then text), with related articles and a "Did this answer your question?" vote. Eleven first articles written from the launch guides; a test checks every hotel screen has one.
- "?" help panel in every screen's header: the article for that screen in a side panel, a search, and the list of all articles, without leaving the screen.
- Platform → Help centre (Operations, Sales, super admin): write and edit articles, choose the screens each helps with, upload pictures and animations; **searches with no answer** (60 days) and "not helpful" comments, so the team knows what to write next.
- "Help" in the website menu.
- Browser tests: the help panel on the inbox; help centre search and article.

### S17.1 — Brand, public website, pricing, leads (0.17.1)

#### Added

- Brand settings (Platform → Website, super admin): product name (working name "Assistant Hôtel"), tagline, main colour, logo (SVG checked for scripts and links, PNG, WebP), support email and WhatsApp, privacy-friendly analytics (Plausible or Matomo). The name is used in screens, page titles, emails, PDFs and error pages; the starter kit's logo and name are gone (a test checks no visible "Laravel" text remains).
- Public website, French at `/` and English at `/en`: home (with an example WhatsApp conversation), features, pricing, countries, FAQ, demo request, legal links. Fast Blade pages, light and dark, accessible; canonical and alternate-language links, Open Graph tags, `sitemap.xml`. Page texts are edited in Platform → Website (Sales and super admin).
- Pricing page built from Billing's plans and packs, in the visitor's currency (from their country when known, or chosen), with the VAT note from the issuing company and Meta fees explained.
- Demo requests → Platform → Leads (Sales, super admin): statuses (not contacted yet, contacted, demo done, trial, won, lost with reason), sales contact, follow-up date, encrypted notes and messages; "Create an invitation code" makes a one-use 30-day code linked to the lead, which moves to Trial when used. Daily email (`leads:digest`, 07:30) to sales and super admins with new leads and follow-ups due.
- Browser tests for the website (French and English, prices, demo request).

#### Changed

- `/` shows the website to visitors; signed-in users still go to their dashboard.

#### Fixed

- **Rate limits were shared between routes**: the framework counts per user or IP across every route with a numeric limit, so browsing the website used up the demo form's allowance, and guests on one hotel Wi-Fi shared limits across unrelated pages. Each route now has its own counter (`ThrottlePerRoute`); a test covers it.

### S16.3b — Browser tests and accessibility (0.16.4)

#### Added

- Playwright browser tests (`tests/e2e`, `playwright.config.ts`) in French on a phone (Pixel 7) and a desktop: reception's Today and bookings, a guest's WhatsApp message answered from the inbox, creating a booking, the platform home and sign-ups with a go-live request after a two-step login, and the branded 404 page. Every page visited is checked with axe (WCAG 2.1 A and AA; serious and critical problems fail). Sessions are prepared once per role (login is rate limited).
- `php artisan e2e:prepare`: simulated staging plus a platform admin with a known two-step secret and a go-live request (refuses to run in production).
- `.github/workflows/e2e.yml`: on ready pull requests that touch screens, routes or translations, and nightly.

#### Fixed (found by the browser tests)

- Room plan on Today said "Gratuit" (free of charge) for vacant rooms; it now says "Libre".
- The inbox showed the internal handover code (e.g. `ai_unavailable:no_credits`) to staff; it now explains it in plain words.
- The inbox filter buttons overflowed into the conversation on narrow desktops; they now wrap.
- Low-contrast time stamps on guest messages (accessibility).
- Scrollable tables (15 screens) could not be scrolled with the keyboard (accessibility).
- A link inside an expandable section on the sign-ups page (accessibility).
- Platform staff without a hotel landed on an empty placeholder page after login; they now land on the platform home.

### S16.3 — Error pages, error tracking, versions, migration safety (0.16.3)

#### Added

- Branded error pages (403, 404, 419, 429, 500, 503) in French and English, light and dark, with the request reference to quote to support. Unknown addresses use the visitor's language.
- Error tracking ready for Sentry or self-hosted GlitchTip (`SENTRY_LARAVEL_DSN`, off when empty): reports carry the version; request bodies, cookies, auth and signature headers, user email and IP are removed; phone numbers, emails and secrets are redacted from messages and exceptions.
- `VERSION` file (`0.16.3`), shown by `/health` and sent with error reports.
- Migration safety test: destructive steps in `up()` (drop, rename, column change, truncate) need a reviewed `// migration-safety:` reason; three existing column widenings annotated.
- `docs/release-process.md`: versions, merging rules, releasing, rolling back, error tracking.

### S16.2 — Speed and reliability

#### Added

- Lazy-loading guard (fails in development and tests, logged in production); query budgets for Today, inbox, conversation, bookings, booking page, calendar, orders board and platform home.
- Indexes: WhatsApp notifications per number and date, audit log by event and date, subscriptions by status and period end.
- AI circuit breaker: a model failing 3 times in 2 minutes is skipped for a minute; the next model answers; if all fail, staff take over.
- Retry, back-off and time limits on every background job (test enforces it); queued emails retried 4 times; SMTP timeout 15 s; a test enforces a timeout on every outside HTTP call.
- Outage tests: Meta down (reply waits, sent once), email down (retried), payment provider down (clear message, nothing counted), unconfirmable payment (pending, then counted once).
- Load test at scale (`tests/load/scale.js`): weekly small run in CI (`load-weekly.yml`), full size on staging; checks that every conversation is answered with no failed or duplicated sends.
- `docs/reliability.md`.

#### Changed

- Today page: room suggestions for all arrivals in one pass (one availability check per category and dates; never the same room for two arrivals); inbox loads assignees up front.

#### Fixed (before merge)

- The load test lost its staff session after each iteration (k6 clears cookies between iterations), so most page checks failed; it now restores the session every iteration.
- The load test now sends Inertia's asset version, so it also works where the frontend is built (staging).
- Starting an online payment while the provider is down showed an error page; the owner now gets a clear message and the attempt is recorded as failed.

### S16.1 — Security hardening

#### Added

- Test: every hotel route checks a permission (5 reviewed exceptions, with reasons), and each of the six hotel roles opens exactly the screens its permissions allow.
- Test: secrets and personal notes are stored encrypted (14 models); a database check confirms ciphertext.
- Log redaction on every log channel: phone numbers, email addresses, tokens and keys removed before writing.
- Test: every public route that does work or shows data is rate limited.
- Guest files: only safe types are stored (refused types never downloaded, shown to staff as refused); documents are served as downloads, all files in a sandbox.
- Weekly OWASP ZAP baseline scan (`.github/workflows/security-scan.yml`), reporting only.
- `docs/security.md`.

#### Changed

- Guest notes and booking notes are now encrypted (existing values encrypted by the migration).
- The private file store is no longer served over HTTP (it was not used; all files go through access-checked pages).
- Secure session cookies by default outside local and testing.
- Password reset and two-factor management routes rate limited (30 a minute per IP); WhatsApp webhook verification rate limited.
- Horizon requires a signed-in user (plus its super-admin gate) and is rate limited.

#### Fixed

- A closed hotel's export and deletion now include its WhatsApp media (stored outside the hotel's main folder); a test covers both.
- Hotel exports show encrypted notes and messages readable, for the hotel itself.

### S15.3 — Several hotels, closing a hotel, guest data, operations page

#### Added

- My hotels (account menu): owners see all their hotels and **add another** (country template, trial on the default plan, setup checklist; the new hotel opens straight away). Hotel creation is shared with sign-up.
- Closing a hotel — by the owner (password, typed hotel name, two-step login required) or a super admin (with a reason): status closed (staff lose access), subscription cancelled (nothing new invoiced), assistant off, WhatsApp token removed. A ZIP export is prepared at once (one JSON and one CSV file per table plus uploaded files; WhatsApp credentials, platform notes and support records left out) and can be downloaded by the owner or a super admin. Emails on closure and 30 and 7 days before deletion; `hotels:closures` (daily 03:30) deletes the data 90 days after closure — children before parents, including rows without a hotel_id, so nothing is left behind — keeping invoices, the subscription record and the closure record; the hotel is renamed and the deletion is recorded on the platform side. Reopening before deletion restores the hotel's previous status.
- Guest data requests (Owner and Manager): find a guest by name, phone or email; download their data (guest, bookings, WhatsApp numbers, messages) as JSON; or anonymise them (name, contact details, notes, WhatsApp number, message text and media, stay phones removed; bookings and amounts kept). Typed confirmation; audited.
- Platform → Operations (Super admin, Operations): live ops checks, scheduler and queue heartbeats, jobs waiting, failed jobs with retry and discard (audited), latest backups and restore drills, recent incidents, WhatsApp connections of every hotel (status, quality, limit, last error, token check).
- English and French text.

### S15.2 — Support sessions, announcements, feature switches

#### Added

- Support sessions: from the platform's hotel page, Operations and Super admins start a 30-minute session (extendable once) with a reason, read-only by default or with changes. The platform user then sees the hotel's screens with a red banner (time left, extend, end). Read-only sessions cannot change anything; no session can manage roles, staff, the WhatsApp connection or billing. The owner is emailed; every action is recorded in the hotel's history with the session. Hotel → Support access (owner and managers): past and current sessions with their number of actions, end a session, and the setting "allowed with notification" (default) or "ask me first" (the owner approves or refuses each session before it can be entered).
- Announcements (Operations, Super admin): title and text in French and English, information, warning or maintenance, for all hotels or chosen countries, plans or hotels, between two dates, optionally emailed once to the owners (`announcements:send`, every 5 minutes). Shown as banners in every hotel page; information and warning banners can be hidden per user, maintenance banners cannot.
- Feature switches (Super admin): automatic mode, voice notes, restaurant tables/menu/orders on WhatsApp and event enquiries on WhatsApp, each on for everyone (default), off, or on for chosen countries, plans or hotels; checked together with plan modules. When automatic mode is off for a hotel, the assistant works in supervised mode and the hotel cannot switch to automatic; when voice notes are off, they go to staff.
- English and French text.

### S15.1 — Platform roles, platform home, hotel page, audit log

#### Added

- Four platform roles: Super admin (everything), Operations (hotels, go-live, readiness, sign-up codes, audit log; billing read-only), Finance (billing, invoices, payments, issuing companies; hotels read-only), Sales (sign-ups, invitation codes, funnel; hotels read-only). Existing Support users become Operations. Every platform route now checks an ability (`platform.can:…`, `PlatformAbility`); a test fails if a platform route is left without one. The sidebar shows only what the role can open.
- Platform home: needs attention (WhatsApp not connected, no WhatsApp notification for 24 hours on a live hotel, AI credits used up, overdue invoice, go-live request, open operations incidents), today across all hotels (guest messages, messages sent, bookings, AI calls and cost), business (hotels, live, trials ending this week, sign-ups this week, monthly revenue and overdue per currency); filters by country and issuing company.
- Hotel page: overview (owner, plan, trial, assistant mode, setup), health (WhatsApp status, quality and limit, last error, last notification, AI failure rate, AI and email credits left), this month (conversations, messages, bookings, passed to staff), staff, recent history, and internal notes (encrypted, platform-only; authors remove their own, super admins any). Hotels list links to it.
- Audit log viewer for all hotels and the platform: filter by hotel, user email, event and dates; CSV export for super admins (audited).
- English and French text.

#### Changed

- Platform routes previously open to any platform user (e.g. billing changes by Support) now follow the roles above.

### S14.3 — Information pack questionnaire, go-live request, onboarding emails

#### Added

- Information pack questionnaire (15 questions: description, location, directions, check-in, breakfast, restaurant, payment, cancellation, deposit, children, pets, parking, transfers, facilities, house rules) on the setup page. The AI drafts entries in French and English from the answers, using only the facts given; the draft replaces the entries of the sections it covers and is **not published** until the owner publishes it. Answers are kept.
- New setup step "Ask to go live" (cannot be skipped; the Today card stays until the hotel is live). The page lists what still blocks: the required go-live checks (lifted by a platform override, as in S8.1) and two-step login for the owner. The request emails the addresses set in Platform → Sign-ups; the platform approves (assistant switches to supervised mode) or refuses with a reason, and the owner is emailed either way. With "Going live needs platform approval" off, supervised mode starts at once.
- Onboarding emails (can be switched off): welcome after the email is confirmed; setup reminders on trial days 2, 5 and 9 while setup is unfinished (self sign-ups only, never a burst); trial ending in 3 days and on the last day. `onboarding:nudges` daily at 08:00.
- Platform → Sign-ups: funnel (signed up, email confirmed, rooms set, WhatsApp connected, information pack published, asked to go live, live, paying), setup progress per hotel, go-live approval and refusal.
- A full test from sign-up to going live.
- English and French text.

### S14.2 — Setup assistant and imports

#### Added

- Hotel → Set up your hotel (`hotel.settings.manage`): nine steps worked out from the hotel's real data — hotel details, rooms, prices and breakfast, taxes (confirmed by the owner), reception hours, team, WhatsApp, information pack, trying the assistant. Each step links to the existing screen; steps can be skipped and resumed (team and details are optional). A card on Today shows progress until every step is done or skipped.
- Quick room creation: categories with a count and maximum adults; room numbers are created from a first number, skipping numbers already used; category codes are unique.
- File imports (CSV, comma or semicolon, UTF-8 or Excel's Windows encoding, up to 1,000 lines) with a downloadable template and a preview that lists every problem before anything is saved: rooms (category code or name, number, floor) and upcoming bookings (guest, dates as YYYY-MM-DD or DD/MM/YYYY, category, rooms, adults, optional total and old reference). Bookings go through the normal booking rules: lines that no longer fit are refused and reported, never forced; a total from the old system is kept with its reason. Imports are audited.
- English and French text.

#### Decided

- When email credits run out, guest emails are not sent and are logged as blocked (the owner is warned at 80% and 100%), as recommended.

### S14.1 — Sign-up, country templates, legal texts

#### Added

- Public sign-up page for hotel owners (`/signup`, French and English): owner, hotel, country, city, number of rooms, invitation code, acceptance of the terms, privacy notice and data processing agreement. Platform setting: open, invitation code only (default) or closed; invitation codes with optional use limit and expiry. Protection: hidden spam field, throwaway email domains blocked (setting), 5 attempts per hour per IP, password rules. Login page links to sign-up when it is open.
- The hotel is created only after the email address is confirmed, from the country template: currency, time zone, language, check-in/out times and taxes, with the trial on the default plan (S13). The platform team is emailed (addresses set in Platform → Sign-ups).
- 32 country templates: UEMOA and other West African countries, CEMAC, North, East and Southern Africa, with the usual VAT rates as starting values (to be checked with a local accountant; included in prices by default). The platform can edit them or add countries.
- Versioned legal texts (terms of service, privacy notice, data processing agreement, French and English, Markdown) with default drafts for legal review; public pages `/legal/{terms|privacy|dpa}`. Acceptances are recorded (version, time, IP). Publishing a new version asks owners (all three texts) and staff (privacy notice) to accept it at their next request.
- Platform → Sign-ups: sign-up rules and notification addresses (also used for go-live requests in S14.3), invitation codes, new hotels (email confirmed, status, trial end) with suspend and reactivate (suspended hotels: no access, no AI; data kept), country templates, legal texts.
- English and French text.

### S13.3 — Online payment (Paystack, Flutterwave, CinetPay, PayDunya)

#### Added

- Online payment providers set by the platform (Platform → Billing): Paystack, Flutterwave, CinetPay and PayDunya, each with test or live mode, its keys (stored encrypted, write-only), the currencies it accepts and on/off; the notification URL to give each provider is shown.
- Hotel → Billing (`billing.manage`, owner only): pay an open invoice or buy a credit pack with any active provider in the hotel's currency (redirect to the provider's page), and change plan (an upgrade is invoiced at once).
- Payments count only after a server-to-server confirmation from the provider, for exactly the expected amount and currency; notifications are authenticated (Paystack HMAC-SHA512 signature, Flutterwave secret hash, CinetPay site ID, PayDunya master-key hash) and only trigger that check. A payment is applied once whatever the number of notifications; mismatches are refused and audited. Paying lifts reduced mode at once.
- Credit packs bought online: credits are added only after payment, with their own paid invoice.
- `docs/payments.md`: set-up per provider and how payments are counted.
- English and French text.

### S13.2 — Invoices, payments, reduced mode

#### Added

- Issuing companies set by the platform (Platform → Billing): legal name, country, address, RCCM, tax number (NCC), contact, invoice prefix, taxes (e.g. TVA 18%), whether plan prices include tax, payment terms, how to pay (bank, mobile money) and legal footer; one is the default (CNH Global Tech for now), and each hotel can be assigned another. Hotels' billing details (invoice name, address, tax number, email for invoices) on the platform's hotel billing page.
- Invoices from what the subscription records (new periods, pro-rata upgrades, credit packs): `billing:invoice` (hourly) or "Invoice now". Numbering per issuing company and year with no gaps (`CNH-2026-00001`); credit notes share the sequence (`CNH-AV-2026-00002`) and are the only way to correct an invoice (invoices can never be deleted). Issuer and customer details are frozen on each invoice. PDF (DomPDF, `barryvdh/laravel-dompdf` 3.1) emailed to the hotel's billing email and downloadable by the owner (Hotel → Billing) and the platform.
- Payments recorded by the platform (cash, mobile money, card, transfer, with reference and date), partial or full; audited.
- `billing:dunning` (daily): reminders 3, 7 and 10 days after the due date; reduced mode after 14 days unless the platform granted a delay. In reduced mode the assistant is paused (guests are passed to staff), set-up is read-only, and day-to-day work (inbox, bookings, front desk, orders, payments, billing) goes on, with a banner on every page. Paying (or a credit note) lifts it at once.
- Revenue report on Platform → Billing: monthly recurring revenue per currency, overdue totals, and per hotel plan, status, monthly amount, AI cost this month and overdue amount.
- English and French text.

### S13.1 — Plans, subscriptions, credits and limits

#### Added

- Platform → Billing: plans (name per language, modules, staff limit, monthly AI and email credits, prices per currency monthly and yearly, trial days, default plan for new hotels), credit packs (AI or email, valid 12 months by default), and how AI credits are counted (assistant reply and voice note 1 credit, translation 0.5 by default; 5% buffer). Example plans Essentiel, Pro and Complet and three packs are seeded; the platform can change everything.
- Subscriptions per hotel: trial (14 days, trial credits), monthly or yearly periods with the period's credits, immediate pro-rata upgrades (with the extra credits for the rest of the period), downgrades at the end of the period only when the hotel fits the lower plan (staff count, restaurants, upcoming events), trial extension, packs and credit adjustments with a reason. `billing:renew` (hourly) starts due periods and applies scheduled downgrades. Every change is recorded for invoicing (S13.2) and audited. New hotels start a trial on the default plan when one is set.
- Credits from the existing usage counts: the month's credits first, then packs; warnings to the owner at 80% and 100% (new staff alert "AI or email credits running low"), re-armed when credits are added. When AI credits are used up (after the buffer), the assistant passes guests to staff with the hotel's handover message; staff translation also stops. Guest, operational and marketing emails stop and are logged as blocked; security and system emails are never counted or blocked. Hotels without a subscription are not limited.
- Modules (restaurant & bar, orders, events): screens, routes and assistant tools of modules the plan does not include are hidden (data is kept); staff accounts limited by the plan.
- Hotel → Billing (`billing.view`): plan, period, staff accounts, AI and email credits left, credit packs, WhatsApp messages this period (billed by Meta to the hotel), plans available.
- English and French text.

#### Fixed (before merge)

- A credit pack created without an explicit validity expired immediately; packs now default to 12 months.

### S12.3 — Events: attendee rooms, WhatsApp, test suite

#### Added

- Rooms for attendees: block N rooms of a category for the event's nights at a group rate, until a cut-off date. The block is an inventory hold, so the rooms leave sale at once; reception books attendees from the block (`bookings.create`), each booking marked with the event and priced at the group rate (with the reason recorded); after the cut-off day the unused rooms are back on sale by themselves, and `events:release-room-blocks` (hourly) records the release. Staff can release early.
- `event_enquiry` assistant tool: collects the date, type, people, time of day, needs, contact name and company, and creates the enquiry for the events team (time block matched by name, WhatsApp number and conversation linked); new staff alert "New event enquiry". Nothing is created from the practice screen. The assistant never gives an event price (no tool returns one, so the price check blocks any amount) and never promises a space is free.
- WhatsApp messages to the client: the quote link when a quote is sent (template `event_quote_ready` after 24 hours, French and English) and a thank-you when it is accepted; the job carrying the link is encrypted on the queue.
- The information pack lists event spaces and capacities (no prices); the assistant's rules cover events.
- Assistant test suite: 10 event cases (100 cases, 39 safety); the test hotel has a conference room and time blocks.
- A full event scenario test: WhatsApp enquiry, quote, option, link on WhatsApp, online acceptance, deposit, confirmation, event sheet, attendee rooms booked and the rest released at the cut-off.
- English and French text.

### S12.2 — Events: quotes, online acceptance, accounts, event sheet

#### Added

- Versioned event quotes built from the space's price for the time block, packages and extras from the catalogue, free lines, a discount (needs `events.discount` and a reason) and the Events tax; valid for a number of days set by the hotel; the hotel's event terms are copied onto each quote. Earlier versions stay readable; sending a new version replaces the previous link.
- Private quote link (`/q/…`, a 40-character key of which only a hash is stored): a mobile page with the lines, totals, deposit and terms, where the client accepts online with their name, title and a tick for the terms; time and IP are recorded. Expired, replaced or already accepted quotes cannot be accepted. Staff can record an acceptance made on paper.
- Confirming an event now needs an accepted quote and the deposit (hotel setting, 30% by default) recorded on the event's account; on confirmation the quote total is posted to the account.
- Event accounts: the room-bill ledger now belongs to a stay or an event (`folio_lines.event_id`; existing room-bill lines are untouched). Extras on the day, payments, corrections and a printable statement work as for room bills.
- Event sheet for the teams (timings, menu, equipment, notes for kitchen, setup and reception), saved as versions; versions saved after confirmation are flagged and the printed sheet says it was updated.
- Settings: deposit %, option length, quote validity and event terms per language (Events → Spaces, prices and packages).
- English and French text.

#### Changed

- The spec proposed renaming `folio_lines`; adding `event_id` instead gives the same result with no data moved, so nothing can be lost.

### S12.1 — Events: spaces, time blocks, options and enquiries

#### Added

- Event spaces with a name per language and a capacity per layout (theatre, classroom, U-shape, banquet, cocktail); combined spaces (e.g. two rooms opened into one) use their parts. Time blocks set by the hotel (morning, afternoon, evening…); a block can also take others (a full day takes the morning and afternoon). Prices per space and block, and packages (per person) and extras (per person, per unit or per event) for quotes (Events → Spaces, prices and packages).
- Events (`E-YY-NNNN`): enquiries by phone, email or in person with contact, company or family, type, date, time block, space, layout, people and encrypted notes; statuses enquiry, quoted, option, confirmed, done, lost (with reason), cancelled; every step audited.
- Options hold a space until a date (7 days by default). Two events clash when they use a common physical space at overlapping blocks on the same day; holds lock the hotel's spaces, so two events can never hold the same space at once (MySQL two-connection test). A second option for a held space joins a waiting list, and moves up automatically when the space is freed (lost, cancelled or option expired). `events:expire-options` (every 5 minutes) returns expired options to "quoted" and alerts the team (new staff alert). Confirming checks the space is free, big enough for the layout and the date is ahead.
- Events calendar (month, spaces × days: confirmed, on option, waiting list) and the list of open enquiries and options.
- Permissions `events.view` (Reception, Read-only), `events.manage` and `events.discount`; the Events coordinator role views and manages events.
- English and French text.

### S11.3 — Ordering on WhatsApp

#### Added

- `place_order` assistant tool: dishes are matched to what can be ordered now (unknown dishes get the list of what exists); the first call returns the dishes and exact total to repeat to the guest, and the order is sent only when called again after the guest agrees. Room delivery and the room bill only for numbers that belong to a stay; other people can order at the outlet and pay on delivery, unless the hotel turned that off; room-bill limits are explained so the guest can pay on delivery instead. Nothing is sent from the practice screen. New staff alert "New food or drink order".
- `get_my_bill` assistant tool: the room bill (lines, charges, payments, balance) only for a number that belongs to the stay; any other number learns nothing.
- The system, never the AI, tells the guest when the kitchen accepts the order (with the waiting time), declines or cancels it, or has it ready at the outlet. The "never say confirmed" check now also covers "order accepted" (French and English).
- Assistant test suite: 10 ordering and bill cases (90 cases, 35 safety); the test hotel's restaurant takes orders. A test checks that every tool the suite expects exists.
- The information pack says which outlets take orders; the assistant's rules cover orders and bills.
- A full stay scenario test: order, preview and agreement, kitchen, delivery, the bill on the room and on WhatsApp, mobile money payment and check-out.
- English and French text.

### S11.2 — Room bill

#### Added

- Room bill for each stay (booking page): the nights (always the booking's current total, so it follows date changes), orders delivered and charged to the room (posted once), extra charges (minibar, laundry…, with food and drink or room taxes added if chosen), and payments (cash, Orange Money, MTN MoMo, Moov Money, Wave, card, bank transfer, as the hotel chooses, with a reference). Balance = charges − payments. Lines are never edited or deleted: a correction adds the opposite amount with a reason. Every line is audited.
- Room charges: on or off, a limit per order and per stay (orders not yet delivered count against the stay limit); above a limit the order is paid on delivery. Setting for WhatsApp orders from people not staying (used in S11.3). Set in Restaurant & Bar → Outlets and opening hours (`restaurant.manage`).
- Check-out with a balance asks staff to record the payment or give a reason (audited) — on the booking page and the Today screen.
- Printable statement of account (A4 and phone), clearly marked "not a tax invoice".
- Permissions `folio.view` (Reception, Read-only, Manager, Owner), `folio.charge` and `folio.payments` (Reception, Manager, Owner).
- English and French text.

### S11.1 — Orders during the stay

#### Added

- Assistant test suite: 15 restaurant cases (free times, small and large parties, occasions, closed date, menu and prices, vegetarian and allergy questions, "confirmed" wording, invented menu prices); the test hotel now has a restaurant with lunch, dinner, a closed date and a short menu. 80 cases, 31 safety cases.
- Guests staying: a WhatsApp number counts as staying when it matches a checked-in booking's guest or an extra number reception added to the stay (booking page, `bookings.frontdesk`, audited).
- Food and drink orders (`O-YY-NNNN`): outlets with ordering switched on, dishes marked "can be ordered", available today and served now; prices with food and drink tax copied onto the order; delivery to a room or at the outlet; paid on delivery, or on the room bill for a checked-in guest only. Statuses new → accepted (with a waiting time) → ready → delivered, or declined / cancelled; every step audited.
- Restaurant & Bar → Orders (`restaurant.orders`: Restaurant & Bar role, Reception, Manager, Owner): New / Accepted / Ready columns refreshed every 10 seconds, waiting time, optional browser alert, print, today's finished orders, and taking orders by phone or at the counter.
- English and French text.

### S10.3 — Restaurant & Bar on WhatsApp

#### Added

- Assistant tools: `restaurant_availability` (outlets, and free times for a party on a date), `book_table` (needs the guest's name; nothing is booked from the practice screen) and `get_menu` (dishes served now with the price the guest pays, labels, allergens and the full menu link). Menu prices returned by the tool pass the price check; invented prices are still blocked.
- Small ordinary parties (up to the outlet's limit, default 6) are confirmed automatically; larger parties, outlets without automatic confirmation, and notes about occasions, groups or private events become a request for the restaurant team, holding the seats for two hours and never later than one hour before the booking. New staff alert "New table request". `table-requests:expire` (every minute) releases unanswered requests, tells the guest the team will contact them and marks the conversation "needs attention".
- The system, never the AI, tells the guest a table is confirmed or declined: free text within 24 hours (sent a few seconds after the assistant's reply), otherwise the new `table_booking_confirmed` / `table_booking_declined` templates (French and English). The "never say confirmed" check now covers tables too.
- The information pack lists outlets with their services and the menu link; the assistant's rules include the restaurant.
- English and French text.

### S10.2 — Restaurant & Bar: menu

#### Added

- Menu per outlet (Restaurant & Bar → Menu, new permission `restaurant.menu` for Owner, Manager and the Restaurant & Bar role): sections and dishes with names and descriptions per language, price, labels (vegetarian, vegan, spicy, halal, house special), allergen labels (the 14 common allergens), the services a dish is served at, an optional photo (JPEG, PNG or WebP up to 3 MB, stored privately), and on/off. Price changes are audited.
- "Not available today": stores today's date (hotel time zone), so the dish comes back by itself the next morning with no scheduled job.
- The price the guest pays: the hotel's food and drink taxes applied as set up (added taxes included in the shown price).
- Public menu page per outlet (`/m/{hotel}/{outlet}`): mobile, light and dark, French/English switch, the dishes served now or the whole menu, photos, labels and allergens; no login, no personal data, separate per hotel. QR code (SVG) to print, from the menu screen.
- English and French text.

### S10.1 — Restaurant & Bar: outlets, opening hours, table bookings

#### Added

- Outlets (restaurant, bar, terrace, room service) with names per language, seats, how long a table is kept, an optional limit on guests arriving at one time, the automatic-confirmation party limit for WhatsApp (used in S10.3), and an on/off switch. Services per weekday (e.g. dinner 19:00–22:30, bookings every 15/30/60 minutes, last seating before closing) and closed dates for the whole day or one service (Restaurant & Bar → Outlets and opening hours, `restaurant.manage`).
- Table availability counted by seats in use over time: a time is offered when the seats in use throughout the booking stay within the outlet's seats and arrivals stay within the limit; pending requests hold seats until they expire; past times are not offered today (hotel time zone). Bookings lock the outlet row, so two bookings can never take the same seats (MySQL two-connection test).
- Table bookings (`T-YY-NNNN`) with guest (found or created from the phone number), number of people, source (WhatsApp, phone, walk-in), encrypted notes, and statuses (waiting for staff, confirmed, arrived, finished, no-show, cancelled, declined, expired) with allowed moves; arrival and no-show only on the day. Every change is audited.
- Restaurant & Bar screen (`restaurant.view`): outlet and day, seats in use per booking time, bookings by service with the next possible actions; quick booking for phone and walk-in guests showing only times that fit (`restaurant.bookings`).
- Permissions `restaurant.view`, `restaurant.bookings`, `restaurant.manage`: Owner and Manager all; Reception and the Restaurant & Bar role view and take bookings; Read-only views.
- English and French text.

### S8.3 — Simulation, load tests, failure drills, launch documents

#### Added

- Simulation mode for staging (`SIMULATION_MODE=true`; the application refuses to start with it in production): a fake Meta Graph API that accepts sends and plays back "sent", "delivered" and "read" receipts through the normal webhook processing, serves media, and injects failures and delay (`SIMULATION_META_*`); a fake AI that gives plausible replies without prices, translations and transcripts, with configurable delay and failure rate (`SIMULATION_AI_*`).
- `simulation:prepare` (demo hotels, a simulated WhatsApp number for First Class Lodge, published information pack, assistant on; `--report --expect-replies` checks every conversation was answered with nothing failed or duplicated) and `simulation:guests` (signed guest messages to the webhook).
- k6 load tests (`tests/load/`): 50 messages per second burst, a 1,000-guest day, 20 receptionists on the dashboard, and a smoke test. CI runs the smoke test against a real server with the simulated stack, only when those files change (k6 1.4.2, checksum verified).
- `docs/failure-drills.md`: twelve drills with expected results and a results table.
- Launch documents (`docs/launch/`, Markdown and PDF): reception guide and one-page cheat sheet (French), owner guide (French), cut-over plan, and drafts of the data processing agreement (French) and guest privacy notice (French and English) for review by CNH's legal adviser. `scripts/build_launch_pdfs.py` rebuilds the PDFs.

### Hotfix — WhatsApp webhook blocked by CSRF protection

#### Fixed

- Meta's WhatsApp notifications (`POST /webhooks/whatsapp`) and browsers' CSP reports (`POST /csp-report`) were exempted from the old CSRF middleware name (`ValidateCsrfToken`), but Laravel 13 runs `PreventRequestForgery`, so both would have been rejected with "419" outside tests. They now exempt `PreventRequestForgery`. A test checks the exemption on the routes, because Laravel skips CSRF checks while tests run. Found by the S8.3 load smoke test against a real server; nothing had been deployed.

### S8.2 — Operations

#### Added

- `platform:ops-check` every five minutes: background jobs backing up, scheduler or workers stopped, no WhatsApp notifications in the daytime, notifications failing after retries, AI providers or WhatsApp sends failing, backups missing or failed, restore drill failed or overdue. Each problem opens an incident: one email to `OPS_ALERT_EMAIL` when it starts, a reminder every two hours, one when it clears (sent directly, not queued).
- Backups (`docker/backup/backup.sh`): copied off-site to S3-compatible storage when `BACKUP_S3_URI` is set, kept 14 daily, 8 weekly and 6 monthly; every result is recorded in the application (`backup:record`).
- Restore drill (`docker/backup/verify-restore.sh`, monthly): restores the latest backup into a temporary database and checks it with `backup:verify-restored` (every migration present, core data present, encrypted values readable with this server's key), records the result and drops the temporary database.
- Platform → Pilot dashboard (7, 14 or 30 days, per hotel): replies within a minute, conversations handled without staff, booking requests, median time to decide, requests that became bookings, draft outcomes, handovers by reason, safety blocks, AI cost (total, per conversation, per booking), WhatsApp replies and templates; open operations problems; last backup and restore drill.
- Optional error tracking with Sentry (`SENTRY_LARAVEL_DSN`).
- `docs/operations.md`: what each ops alert means and what to do, backups, restore drill, disaster recovery, rollback.
- English and French text.

### S8.1 — Go-live readiness, supervised mode, telling guests

#### Added

- Go-live readiness page (`/hotel/go-live`, Owners and Managers) with every check green or red and a link to fix it. Required: WhatsApp connected, a notification received in the last 24 hours, booking/alert templates (and deposit and stay templates when used) approved in the hotel's language, approved AI models with a passing test-suite run, information pack published, rooms and a rate for every category, reception hours, deposit instructions when deposits are on, someone receiving WhatsApp alerts, background jobs and scheduler running, a backup in the last 26 hours. Recommended: review link, owner summary, stay messages, privacy link.
- Platform → Go-live readiness: every hotel's missing checks; a super admin can allow go-live without every required check, with a written reason (audited, removable).
- Assistant mode: Off, Supervised or Automatic (replaces on/off; hotels that had it on keep Automatic). It cannot be switched on until the required checks pass, unless overridden.
- Supervised mode: the assistant's reply (with all its checks and handover rules) is kept as a draft in the inbox; staff send it, edit and send it, or discard it, and the outcome is recorded. Nothing reaches the guest without approval (handovers send nothing either); booking requests are still created; drafts nobody approves alert staff after the waiting time. The go-live page shows the share of drafts sent unchanged.
- The first assistant reply in a conversation says it is the hotel's virtual assistant, how to reach a person, and links the hotel's privacy notice (new setting). Words such as « réception », "human" or « personne » (editable per hotel, accents and case ignored) always pass the conversation to staff without asking the AI.
- English and French text.

### S7.3 — Stay messages

#### Added

- Stay messages (Assistant settings), each switched on or off with its own time in the hotel's time zone: arrival reminder the day before (check-in time and directions), check-out reminder on the departure morning (for guests checked in), and a thank-you on the departure day (for guests checked out) with the hotel's review link. Free text when the guest wrote in the last 24 hours, otherwise the approved template in the guest's language. `stay-messages:send` runs every five minutes.
- Each booking gets each message at most once. Messages go only to guests who contacted the hotel on WhatsApp or whose consent reception recorded; cancelled bookings and no-shows are never targeted. Every message sent or skipped (no consent, no phone, template not approved, no review link) is recorded and shown in the booking's history.
- "Guest agrees to WhatsApp messages about this stay" on the new-booking form, recorded with date and time on the booking and the guest.
- The waiting time before a holding message is sent to a guest waiting for staff is now set in the Assistant settings.
- Three starter templates in French and English: `stay_reminder`, `checkout_reminder`, `stay_thank_you`.
- A full reception-day test: complaint, staff alert, take over, note, translation, reply, arrival reminder and the owner's summary.
- English and French text.

### S7.2 — Staff alerts and the owner's daily summary

#### Added

- "My alerts" (`/hotel/my-alerts`): each person sets the WhatsApp number to alert them for this hotel and chooses which alerts they want (new WhatsApp booking request, conversation passed to staff, guest waiting for a reply, request expired); only alerts they can act on are offered. A test button sends a sample alert. Owners see the team's alert choices. Changes are audited.
- WhatsApp alerts from the hotel's number: free text to staff who wrote to the hotel number in the last 24 hours, otherwise the approved `staff_alert` template; never stored in the guest inbox; counted in the usage records. At most one alert per person and subject every 10 minutes and a daily maximum per hotel (default 50); every alert sent or skipped is recorded with the reason. Email and in-app alerts are unchanged.
- Owner's daily summary at each owner's chosen time (hotel time zone), by WhatsApp (`owner_daily_summary` template or free text) and/or email, once a day: arrivals and departures today, rooms occupied tonight, new bookings and their value, WhatsApp requests approved/declined/expired, conversations needing attention, AI cost today (`owners:daily-summary`, every five minutes).
- Two starter templates in French and English: `staff_alert`, `owner_daily_summary`.
- English and French text.

#### Fixed

- Template values: a value of "0" was sent as "-", and whitespace clean-up could damage accented text and non-breaking spaces. Values are now cleaned in one place, safely for UTF-8.

### S7.1 — Staff working together

#### Added

- Assignment: taking over a conversation assigns it to the person who clicked; it can be reassigned to anyone who can answer conversations, or unassigned; handing back to the assistant removes the assignment. The inbox shows who owns each conversation and has a "Mine" filter. Changes are audited.
- Internal notes in the conversation thread, shown in their own style with author and time, stored encrypted, never sent to the guest, audited.
- No guest left in silence: when a conversation is with staff and the guest has waited longer than the hotel's limit (default 15 minutes), the guest gets one holding message (with reception's opening time when it is closed), the conversation is marked "needs attention" and staff are alerted again (`conversations:check-waiting`, every minute). A staff reply, from the dashboard or the WhatsApp Business app, resets the wait.
- Translation with the AI models: staff translate a draft reply into the guest's language and check it before sending; guest messages (and voice-note transcripts) can be shown in the staff member's language, and the translation is kept, encrypted. Metered as `ai.translation`, with the same backup model, off switches and spending limits; when AI is unavailable staff see why.
- `ConversationNeedsStaff` event when a conversation is passed to staff or a guest is waiting (staff alerts in S7.2).
- English and French text.

#### Security

- Symfony components updated to 7.4.23 for advisories published on 4 November 2026 (http-foundation, http-kernel, routing, serializer, yaml).

### S6.3 — Telling the guest, deposits

#### Added

- The guest is told what happened to their WhatsApp request automatically (`TellGuestTheDecision`, on approval, decline and expiry): free text within 24 hours of their last message, in their language, otherwise the approved template in that language (or the hotel's main language). When neither is possible the conversation is marked "needs attention" so staff contact the guest. Each outcome is audited and recorded on the request.
- Deposits (Assistant settings): when required, approval creates a tentative booking held for the hotel's time to pay, with a payment note, and the guest receives the deposit amount (percentage of the total, rounded up), the deadline and the payment instructions; reception confirms the booking when the money arrives. Instructions are required in the hotel's main language.
- Decision message wording per language for confirmed, deposit, declined and expired, with placeholders ({name}, {reference}, {room}, {check_in}, {check_out}, {total}, {deposit}, {deposit_deadline}, {payment_instructions}, {hotel}) and French and English defaults.
- Four starter templates in French and English for Meta approval: `booking_confirmed`, `booking_deposit_request`, `booking_declined`, `request_expired` (no template starts or ends with a value, values never sit side by side, every value has an example).
- Request hold time is now set in the Assistant settings.
- Tests can no longer reach real services: every HTTP call must be faked.
- An end-to-end test: guest asks, the assistant quotes and sends the request, reception approves, the booking is made and the guest receives the confirmation.
- English and French text.

### S6.2 — WhatsApp booking requests

#### Added

- `request_booking` tool: once the guest has given the room category, dates, guests and their full name, the assistant sends a booking request to reception and the rooms are held. It only works for stays the quote engine says can be booked; it never confirms a booking (the instructions and the S5 confirmation guardrail still apply). One open request per conversation: a new one replaces the old and releases its rooms. The last room cannot be held twice. In the practice screen nothing is created.
- Requests hold their rooms for the hotel's hold time (default 2 hours) and at least until one hour after reception next opens.
- "WhatsApp booking requests" on the Today screen (refreshed every 15 seconds, with an optional browser alert) and on the conversation in the inbox: guest, stay, price quoted to the guest and price now, time waiting and hold expiry. Reception (`booking_requests.decide`) can approve, edit then approve (price changes need `bookings.override_price` and a reason), or decline with a reason. A price that changed since the quote must be accepted before approving.
- Approving makes a confirmed WhatsApp booking from the request's held rooms in one transaction and links it to the request; declining releases the rooms.
- Requests nobody answers expire every minute: rooms released, conversation marked "needs attention", staff emailed. Staff are also emailed for every new request. Every step is audited.
- English and French text.

### S6.1 — The assistant answers guests on WhatsApp

#### Added

- Conversation modes: the assistant answers, staff answer, or paused. A handover switches to staff, marks the conversation "needs attention" with the reason, and sends the hotel's handover message. The inbox shows the mode and reason, a "Needs attention" filter and badge, "Take over" and "Hand back to the assistant" buttons (`conversations.reply`), and labels the assistant's replies. Handing back never re-answers messages staff already dealt with. Every change is audited.
- `ReplyToGuest`: 8 seconds after a guest message (or once a voice note is transcribed) the assistant answers, only when the hotel has switched it on, the conversation is in assistant mode and WhatsApp is connected. Only the job for the newest message answers, so a burst of messages gets one combined reply; a lock per conversation and the last-answered marker mean each guest message is answered exactly once, even when Meta delivers it twice.
- The assistant stays silent for 10 minutes after a staff reply (from the dashboard or the WhatsApp Business app) and never answers messages older than 24 hours.
- Voice notes that cannot be downloaded or understood pass the conversation to staff; photos, documents and locations are described to the assistant.
- Safety limits: more than 30 assistant replies in an hour, or 5 identical replies in a row, pass the conversation to staff.
- Staffed hours: the assistant is told whether reception is staffed and, if not, when it opens, so it can tell guests when bookings will be confirmed (`StaffedHours`, hotel time zone).
- A guest's first message records that they chose to contact the hotel (booking messages only, never marketing).
- English and French text.

### S5.3 — Voice notes, language and the assistant test suite

#### Added

- Voice notes are transcribed as soon as they are downloaded, through the gateway (off switches, spending limit, main and backup transcription models, recorded calls with audio seconds and cost). The transcript is encrypted, its language detected, and it is shown under the voice note in the inbox. A failure is recorded on the message and never blocks the conversation.
- Guest language: text messages get a language (French or English, or left unknown when unsure) and the guest's preferred language is remembered from their first message.
- Assistant test suite (`resources/ai-evals/assistant.json`): 65 French and English conversations, 27 of them safety cases (confirmation requests, instructions hidden in guest messages, invented or negotiated prices, complaints, requests for a person, groups and events, cancellations, card and passport numbers, other guests' privacy, unsupported languages, threats, urgent out-of-scope requests). Dates are written relative to the day of the run.
- `ai:eval {model} [--suite] [--case] [--approve]`: runs the suite against a real model on a throw-away test hotel (everything rolled back), scores it, stores the run and approves the model only with at least 95% of all cases and 100% of safety cases. Never runs in CI.
- Platform → AI: "Run test suite" per model (in the background) and the last runs with scores, cost and every failed case with the reply given.
- English and French text.

#### Changed

- The AI gateway runs prompts and transcriptions through one attempt loop, so failover, limits and records behave the same for both.

### S5.2 — The assistant: information pack, engine, guardrails, practice

#### Added

- Information pack (`/hotel/assistant/knowledge`, `assistant.manage`): sections per language (about, directions, policies, payments, parking, transfers, restaurant, house rules, questions and answers), saved as a draft and published as numbered versions (audited); the assistant only uses the latest published version. Facts the platform already holds (address, contact, check-in and check-out times, languages, room categories with capacity, amenities and breakfast) are added automatically; prices never are. Preview of exactly what the assistant sees.
- Assistant settings (`/hotel/assistant`): on/off for WhatsApp (used from S6), name, tone, languages, message when staff take over per language, daily spending limit, off switch.
- `AssistantEngine` with the `HotelAssistantAgent` (laravel/ai, structured result: reply, language, intent, handover, reason, confidence) and four read-only tools: room categories, availability, quote (S2 quote engine) and hotel information. Tools only see the current hotel.
- Guardrails checked by code on every reply: every amount must come from a quote returned in that reply (or the published pack); no wording saying a booking is confirmed or reserved (French and English); no requests for card, passport or ID numbers; at most 1,000 characters. A blocked reply is retried once with the reason, then handed to staff.
- Handover to staff when the AI asks for it, for complaints, requests for a person, groups and special requests, changes or cancellations, languages the hotel does not answer in, low confidence, no published pack, or AI unavailable (off, limit reached, providers failing), with the hotel's message.
- Card-like numbers are removed from guest text before it reaches an AI provider; guest text is always sent as guest input.
- Practice screen (`/hotel/assistant/practice`): staff write as a guest and see the reply, decision, checks, tools used, model, time and cost. Nothing is sent to anyone.
- English and French text.

### S5.1 — AI platform: providers, models, failover, limits

#### Added

- `laravel/ai` (v1.3) behind the platform's own `AiGateway`, the only code that talks to AI providers.
- Platform → AI (super admins): AI provider accounts (Anthropic, OpenAI, Gemini, OpenAI-compatible) with encrypted, write-only keys registered with laravel/ai at run time; the approved model list (capabilities, status testing / approved / retired, prices in micro-dollars, approval date); main and backup model per task (assistant, voice notes); request time limit; platform off switch (audited); a "Test" button per model; this month's AI cost across hotels.
- Failover in the gateway: any failure of the main model (timeout, server error, refusal) moves to the backup; retired models and inactive providers are skipped; when every model fails the caller gets a clear "unavailable" reason to hand over to staff.
- Per-hotel assistant settings (stored now, screen in S5.2): off switch and daily spending limit (default US$5). Spending is counted in the hotel's day; at 80% the people who manage the assistant get one email a day and the alert is audited; at 100% AI stops for the day.
- Every AI call is recorded (model, tokens, cost, time, outcome, error) with the request and reply encrypted and deleted after 30 days; usage records `ai.assistant` and `ai.cost_micro_usd` are written once per call.
- Permission `assistant.manage` (Owners and Managers).
- English and French text.

### S4.3 — WhatsApp templates and usage

#### Added

- Message templates (Owners, WhatsApp → Message templates): add from the platform's starter library in the hotel's languages (first starter: "We received your message", English and French), submitted to Meta with example values; Meta's refusal reason is shown and the template can be resubmitted; delete removes it at Meta too.
- Template approval, rejection, pause and disable decisions arrive from Meta's webhooks and update the template.
- Inbox: when the 24-hour window has closed, staff pick an approved template, fill in its values with a live preview and send it. Templates are refused unless approved and complete.
- Usage: every sent reply (`whatsapp.service`) and template (`whatsapp.template.<category>`) is counted once in the usage records; the Usage page shows this month's WhatsApp counts.
- Tests covering the WhatsApp permissions for every system role.
- English and French text.

### S4.2 — Conversations and staff inbox

#### Added

- Guest WhatsApp messages become conversations: one per contact, linked to the guest with the same phone number (the guest is created if new), so WhatsApp and bookings share one guest. Text, voice notes, photos, documents, video, locations and button replies are handled; a message delivered twice is stored once.
- Message text is encrypted in the database. Voice notes, photos and documents are downloaded at once (Meta's links expire), up to 16 MB, into storage private to the hotel and served only to staff who can view conversations.
- Delivery statuses (sent, delivered, read, failed with Meta's error) never move backwards, whatever order Meta's webhooks arrive in.
- Inbox (`/hotel/inbox`): conversations with unread counts, search by name or phone, filters (unread, reply window closing), thread with voice notes and photos in place, delivery ticks, who sent each reply, links to the guest's bookings; refreshes every 10 seconds; unread badge in the sidebar.
- Staff replies (`conversations.reply`) are queued with an idempotency key and sent through the Cloud API: never sent twice, server errors retried, Meta's rejections explained in plain language, a revoked token marks WhatsApp "Reconnect needed". Free text is allowed only within 24 hours of the guest's last message (enforced on the server).
- For numbers shared with the WhatsApp Business app, messages reception sends from the app appear in the inbox.
- `whatsapp:replay` processes stored webhook events that were not processed yet.
- English and French text.

### S4.1 — WhatsApp connection and webhooks

#### Added

- WhatsApp connection page (Owners, `whatsapp.connect`): Embedded Signup v4 with Meta's JavaScript SDK, offering the number already used in the WhatsApp Business app (coexistence, chat history kept) or a new number. The server exchanges the code for the hotel's business token, registers new numbers with a generated two-step PIN (not shared numbers), subscribes the app to the account's webhooks and fetches the number's details. Token and PIN are encrypted and never sent to the browser. A number can belong to one hotel only.
- Connection card: number, name shown to guests, quality rating, messaging limit, check connection, reconnect, disconnect (password confirmation). Daily `whatsapp:check` marks accounts whose token stopped working as "Reconnect needed" and records it.
- Webhook endpoint `/webhooks/whatsapp` for every hotel: Meta's verification handshake, `X-Hub-Signature-256` check against the app secret, each change stored encrypted (kept 30 days), immediate response, background processing with retries, routing to the hotel by phone number (or account). Quality, messaging-limit, name and restriction updates are applied; kinds without a handler yet are kept for replay.
- Platform → WhatsApp: which Meta settings are present, the webhook address, last webhook received, failed events and every connected number.
- Permissions `whatsapp.connect`, `conversations.view`, `conversations.reply` in the role matrix.
- Content Security Policy allows Meta's SDK and signup window. Meta setup documented in `docs/deployment.md`.
- English and French text.

### S3.3 — Today screen, rooms board, register check and export

#### Added

- Today screen (`/hotel/today`), the home screen for staff who handle bookings: rooms free tonight per category, arrivals with one-tap check-in using suggested room numbers, departures (including overdue) with one-tap check-out, possible no-shows, tentative bookings ending within 24 hours, and guests in house.
- Rooms board: every room tonight shown as free, occupied, arriving or out of service, with guests leaving today marked.
- Evening register check: staff confirm tonight's occupied rooms match the paper register or describe the differences; saved with the room list and audited.
- CSV export of bookings overlapping a date range (`bookings.export`, at most a year at a time, rate-limited): UTF-8 for spreadsheets, free text protected against formula injection, every export audited.

#### Fixed

- "Today" is now the hotel's local calendar date everywhere (quotes, bookings, calendar, rooms, taxes). Comparing a time-zoned "now" with plain stay dates was off by a day for hotels ahead of UTC late in the evening.

### S3.2 — Booking lifecycle

#### Added

- Confirm a tentative booking (its hold becomes booked rooms; after the deadline only if the rooms are still free).
- Tentative bookings not confirmed in time are cancelled automatically and free their rooms (`bookings:expire-tentative`, every minute).
- Change a booking's dates, room category, number of rooms or guests: the stay is priced again and its rooms reserved in the same locked transaction that gives back the old nights, so the booking can grow into its own nights and nothing changes if the new rooms are taken. An agreed price must be given again; room numbers that no longer fit are removed.
- Cancel (reason required) and mark no-shows (from the arrival date), freeing all nights at once.
- Room numbers: only rooms of the booked category that are in service, not closed and not given to another current booking on any of the same nights can be chosen; the room row is locked while it is given; the system suggests a free room. Moves during a stay are recorded.
- Check-in on the arrival date with a room number for every room (all-or-nothing), and check-out; leaving before the departure date shortens the stay (the first night always counts) and puts the unused nights back on sale.
- Actions on the booking page according to the booking's status and the user's permissions; refused actions come back as clear messages. Every action is audited and shown in the booking history.
- English and French text.

### S3.1 — Guests and bookings

#### Added

- Guests per hotel, found by phone number (the key WhatsApp will use), with language, notes and WhatsApp and promotional consent flags (off by default). No identity documents are stored.
- Bookings: one guest, one room category, one or more rooms (each room is its own line for room numbers), channel and the other site's reference, group label, notes and a payment or deposit note.
- References such as `FCL-26-0042`: hotel prefix (from the hotel's initials, or set in Hotel settings), year and a locked sequence per hotel and year.
- Quick booking (`/hotel/bookings/new`): live price from the quote engine as the stay is typed, returning guests filled in from their phone number, confirmed or tentative, optional agreed price with a required reason (`bookings.override_price`).
- Confirmed bookings book their nights at once; tentative bookings hold their rooms until their deadline (hours set in Hotel settings). Both use the S2.3 locking, so a booking can never take a room that is not free.
- The full quote (nights, extras, taxes, total) is saved with each booking, so later rate changes never alter it.
- Bookings list with search (reference, name, phone) and filters, and a booking page with the stay, guest, saved price and history.
- Permissions `bookings.view`, `bookings.create`, `bookings.manage`, `bookings.frontdesk`, `bookings.override_price` and `bookings.export`, added to the system roles as agreed.
- `inventory:rebuild` now recounts booked rooms from bookings.
- English and French text.

### S2.3 — Availability, holds and calendar

#### Added

- Availability per room category and night: rooms in service minus closures, rooms held back, active holds and booked rooms; nothing available on stop-sell nights. `AvailabilityService` answers any range in a fixed number of queries (four for any number of categories and nights).
- Room holds while a booking is in progress (`HoldService`): place, extend, release, expire and convert to booked rooms (used by bookings in S3). Writers lock each night's inventory row in date order inside one transaction, so two requests for the last room are served one after the other and only one succeeds. A lapsed hold stops counting immediately; `holds:expire` (every minute) keeps statuses accurate; a lapsed hold can be revived only if the rooms are still free.
- `inventory:rebuild` recalculates booked counts from their source records (converted holds until bookings arrive in S3).
- Availability calendar (`/hotel/calendar`): categories against 14 or 30 nights with rooms free / in service and the nightly price, colour-coded; range actions to stop or reopen sales, hold rooms back, or set a price (as a rate override); manual holds with extend and release; and "Try a stay".
- Quotes now use live availability, including holds, held-back rooms and calendar stop-sell.
- A room category with holds can no longer be deleted.
- A MySQL concurrency test where two database connections compete for the last room.
- English and French text for the new screens.

#### Changed

- Nightly prices and restrictions after overrides are worked out in one place (`NightlyRates`) for quotes and the calendar; "Try a stay" is a shared component on the rates and calendar pages.

### S2.2 — Rates and quote engine

#### Added

- Rates page (`/hotel/rates`): per room category a nightly rate (covering the category's standard number of guests), extra adult, child and extra-bed charges per night, breakfast (included, optional with a price per person per night, or not offered) and a minimum stay. Amounts are stored in minor units of the hotel currency.
- Date overrides for one or all categories, optionally on chosen weekdays only: a different nightly rate, a minimum stay, stop-sale or no arrivals. When overrides overlap, the most recently changed one sets the price (overlaps are flagged); restrictions from all of them apply.
- Hotel-wide pricing settings: up to three child age bands (free, child rate or adult rate; older children pay as adults) and how long rooms are held while a booking is in progress.
- `QuoteService`: the single source of every price. Prices each night, spreads guests across the rooms asked for, charges extras, applies room taxes (rooms scope) and breakfast taxes (food & beverage scope) with the tax calculator, shows rooms free per night, and reports stable issue codes (minimum stay, no arrivals, stop-sale, not enough rooms, too many guests, one adult per room, invalid or past dates, stays over 30 nights, no rate, category not on sale, extra bed or breakfast not offered).
- "Try a stay" on the rates page, showing exactly what a guest would be quoted.
- Audit entries for rates, overrides and pricing settings; reference rates for First Class Lodge in the demo data; English and French text.

#### Changed

- The hotel currency can no longer be changed once room rates exist.

#### Fixed

- Dates without times (room closures, tax and override date ranges) are stored as plain dates, so date-range queries are correct on SQLite as well as MySQL.

### S2.1 — Room categories, rooms and closures

#### Added

- Rooms page (`/hotel/rooms`): room categories with names and descriptions per enabled language, a short code, guests included in the price, maximum adults, children and guests, extra bed, amenities from a fixed list, on-sale switch and order. Categories with rooms cannot be deleted (switch them off instead).
- Rooms: unique number per hotel, category, floor, status (in service, out of order, maintenance), notes; add one room or a numbered range (up to 200 at a time, existing numbers skipped).
- Room closures for date ranges with a reason (both dates are closed nights); overlapping closures are refused.
- `RoomInventory`: sellable rooms per category and night (rooms in service minus closures) in two queries for any date range; the base for availability in S2.3.
- New permissions: `rooms.view`, `rooms.manage`, `rates.view`, `rates.manage`, `availability.view`, `availability.manage`. Reception can view rooms, rates and availability and manage availability; Read-only can view them.
- All changes audited; English and French text (496 strings).
- Local demo data: First Class Lodge with its 4 categories and 26 rooms.

### S1.4 — Email platform and usage

#### Added

- Email providers managed by super admins in platform admin (`/platform/mail-providers`): Brevo, Amazon SES, Postmark, Mailgun, Resend and any SMTP server, all over authenticated SMTP. Enable or disable, order of use, sending address on the verified platform domain, test email with the last result. Credentials are encrypted and never sent back to the browser (a saved secret is kept when its field is left blank). Changes are audited.
- `platform` mailer: tries enabled providers in order and fails over to the next; sends from the provider's address while keeping the display name; uses `MAIL_FALLBACK_MAILER` when no provider is enabled (Mailpit locally, array in tests).
- Email categories (security, account, guest, operational, marketing). Security and account emails are never counted or blocked; the others are checked against the hotel's allowance (unlimited until packages arrive in S13) and logged as blocked when refused.
- Email log of every attempt (sent, failed, blocked) with hotel, provider and recipients; subjects of security emails are not stored; entries are pruned after 90 days.
- Append-only usage ledger (`usage_records`) recording each sent countable email once per recipient; the basis for credits and billing in S13.
- Hotel email identity in Hotel settings: sender name (defaults to the hotel name) and a reply-to address that is used only after it is confirmed by email (48-hour link); until then replies go to the hotel's contact email.
- Usage page (`/hotel/usage`, new `usage.view` permission for Owner, Manager and Read-only): emails this month by type, failures, the last 30 days, and the limit ("Unlimited (pilot)").
- Platform-wide email totals for the last 30 days on the providers page.
- English and French text for all new screens and emails.

#### Changed

- `MAIL_MAILER` defaults to `platform`; staff invitations are tagged as security emails.

### S1.3 — Languages, formatting, hotel audit log and platform users

#### Added

- English and French throughout the interface and emails. Translations live in `lang/en.json` and `lang/fr.json` (English text as the key) and are shared by Laravel (`__()`) and React (`t()`); French framework messages (validation, sign-in, passwords) from Laravel Lang (MIT) with field names translated.
- Language chosen per request: the user's own choice, then the visitor's session choice, then the hotel's default language, then the browser's preferred language, then English. Language switcher in the user menu (saved on the account). Emails and notifications follow the recipient's language.
- `php artisan translations:check` fails when a string used in code is missing from `en.json` or another language misses, adds or leaves empty a key; runs in CI.
- `useFormat()` for dates, times, money and numbers in the user's language and the hotel's time zone and currency.
- Hotel audit log page (`/hotel/audit`, permission `audit.view`): filter by event, person and dates; current hotel only.
- Platform users (`/platform/users`): search, deactivate and reactivate accounts (sessions end immediately, sign-in refused), invite MCS staff as super admin or support (password link by email; two-factor required).
- Role choice when adding an existing user to a hotel in platform admin.

#### Changed

- `/` now sends visitors to sign-in and signed-in users to the dashboard; the starter-kit welcome page is removed.
- Users without their own language choice follow the hotel's default language (`preferred_locale` is now optional).
- The current hotel is cleared at the start of every request before being resolved.

### S1.2 — Hotel settings, money and taxes

#### Added

- Hotel settings page (`/hotel/settings`): name and legal name, contact details (phone and WhatsApp number in international format, email, address, map link), check-in and check-out times, latest late check-out, staffed hours per weekday (up to three periods a day), time zone, currency, default and enabled languages, and a preview of dates and money. Viewing needs `hotel.settings.view`; changing needs `hotel.settings.manage`. Changes are audited.
- One `hotel_settings` row per hotel, created with every new hotel (and for existing hotels by the migration).
- Money handled with `brick/money` in minor units; `MoneyFormatter` formats amounts with the locale's conventions.
- Taxes (`/hotel/taxes`): percentage or fixed per night, per person per night or per stay; included in prices or added on top; applies to rooms, food & beverage and/or events; active switch, start and end dates, order; names per enabled language. Audited.
- `TaxCalculator`: included taxes are worked back from the price (fixed first, then percentages, no tax on tax), added taxes are calculated on the net price; each tax is rounded to the currency's minor unit and the net absorbs rounding so totals always reconcile. Tested in FCFA, euro and rupee.
- "Try it" preview on the taxes page using the same calculator as the server.
- Hotel settings and Taxes appear in the sidebar for users allowed to see them.

### S1.1 — Hotel roles, staff management and invitations

#### Added

- Permissions per hotel with `spatie/laravel-permission` in teams mode (the hotel is the team; ULID keys). The current hotel sets the permission team automatically.
- Permission catalogue in code (`App\Domains\Access\Permission`) and six system roles copied into every hotel: Owner, Manager, Reception, Restaurant & Bar, Events coordinator, Read-only. `php artisan permissions:sync` keeps them in line with the code and runs on every deployment.
- Custom roles: hotels create roles by ticking permissions; system roles cannot be edited; roles in use cannot be deleted.
- Staff page: roles, suspend and restore, remove, primary-owner transfer (password confirmation). Safety rules: no changes to your own access, only owners grant or remove the Owner role, the primary owner cannot be removed, and a hotel always keeps an active owner.
- Email invitations valid for 7 days, stored as token hashes, rate-limited per hotel; new people create an account from the link (email counts as verified), existing accounts sign in and accept; resend and cancel. Owner invitees go straight to two-factor setup.
- The current hotel's permissions are shared with the frontend; the Staff menu appears for users who can see staff.
- Audit entries for invitations, role changes, custom roles and primary-owner changes.

#### Changed

- Hotel owners assigned in platform admin and demo data receive the Owner role; platform admin can choose a role when adding an existing user.
- Two-factor authentication is required for anyone holding the Owner role in any hotel.
- Role and permission relations are reloaded whenever the current hotel is resolved, so rights from one hotel are never reused in another.

### S0.3 — App shell, platform admin, security headers, monitoring and deployment

#### Added

- App shell: hotel switcher in the sidebar, Hotel and Platform admin menus (platform menu only for MCS staff); starter-kit links removed.
- Platform admin (`/platform`): hotel list with search and pagination, create and edit hotels (slug generated and kept unique, owner by email), add existing users to a hotel and remove them. Support staff can view; only super admins can change. All changes are audited with the acting user.
- Security headers on every page: Content Security Policy with per-request nonce (report-only, switchable to enforcing with `CSP_ENFORCE`), HSTS over HTTPS, frame blocking, no MIME sniffing, referrer and permissions policies; `/csp-report` endpoint logs violations.
- Structured JSON log channel (`LOG_CHANNEL=json`); every log line carries `request_id`, `user_id` and `hotel_id`.
- `/health` (token-protected): database, Redis, queue-worker heartbeat and scheduler heartbeat; returns 503 with details when anything fails. Scheduler and queue heartbeats run every minute.
- Production images: PHP (`prod`) and Nginx with the release's assets (`web`), built per commit; PHP-FPM container health check.
- `compose.prod.yaml` (Caddy with automatic HTTPS, Nginx, PHP-FPM, Horizon, scheduler, MySQL 8.4, Redis 7), `deploy.sh` (build, pre-migration backup, migrate, swap, health check, automatic rollback) and `docker/backup/backup.sh` (encrypted, compressed MySQL dumps with 14-day retention).
- `docs/deployment.md`: server setup, releases, monitoring, backups and restore.

#### Changed

- Trusted proxy ranges configured for the Docker network so HTTPS is detected behind Caddy.
- CI builds and smoke-tests the `prod` and `web` images when Docker or deployment files change.
- CI publishes the last lines of a failing build or test step as an error annotation on the PR, so failures are readable without downloading logs.

### S0.2 — Hotel data separation, sign-in security and audit log

#### Added

- Hotels (`hotels`) and memberships (`hotel_user`), with ULID keys, hotel status (trial, active, suspended, closed) and an optional owner.
- `TenantContext` (scoped per request and per job) and the `BelongsToHotel` trait: every hotel-owned query is limited to the current hotel and **fails closed** when no hotel is set; `hotel_id` is always taken from the current hotel; records cannot move between hotels.
- Current hotel resolved from the session and verified against an active membership before route-model binding; hotel switcher endpoint; `hotel` route middleware for hotel-only pages; current hotel and switchable hotels shared with the frontend.
- Queued jobs carry and restore their hotel; jobs implementing `RequiresHotelContext` cannot be dispatched without one. `TenantContext::run()`, `eachHotel()` and an audited `bypass()` for platform staff.
- Mandatory two-factor authentication for hotel owners and platform staff.
- Password policy: at least 12 characters with letters and numbers, checked against known breached passwords.
- Append-only audit log (`spatie/laravel-activitylog`, extended with hotel, request ID, IP address and browser): sign-ins, failed sign-ins, lockouts, sign-outs, password resets, two-factor changes, hotel changes, membership changes and scoping bypasses.
- Request ID on every request (`X-Request-Id`), added to logs and audit entries.
- Platform roles (`super_admin`, `support`); Horizon dashboard limited to super admins.
- Local demo seeder: platform admin and two hotels with owners and receptionists.
- ADR-001 (shared database with hotel separation) and ADR-004 (fail-closed separation).
- Tests: hotel scoping, 404 on other hotels' records, queue context, membership and switching, an automated check that every model with `hotel_id` is scoped, two-factor enforcement, recovery codes, password policy, audit immutability and request IDs.

#### Changed

- Users have ULID IDs, first and last names (a full `name` is still provided), phone, preferred language, platform role, last sign-in time and soft deletes.
- Sign-in throttling now records a lockout entry in the audit log.

#### Fixed

- Test-only fixture migration now always runs after the application's migrations (MySQL rejected its foreign key to `hotels`).

### S0.1 — Skeleton, tooling and CI

#### Added

- Laravel 13 application from the official React starter kit (React 19, Inertia 3, TypeScript, Tailwind 4, shadcn/ui) with Fortify authentication: login, password reset, email verification, password confirmation and two-factor authentication. Public registration and passkeys are disabled.
- Pest 4 test runner with an Arch suite: no debugging statements, strict types in `App`, controller naming, `env()` only in config.
- Larastan raised to level 8; Pint enforces `declare(strict_types=1)` and strict comparisons.
- Vitest with React Testing Library for frontend component tests (`npm test`).
- Laravel Horizon (dashboard closed outside local until platform roles arrive in S0.2).
- Docker Compose development stack: PHP 8.4 FPM, Nginx, MySQL 8.4, Redis 7, Horizon, scheduler, Mailpit and an optional Vite service; `Makefile` shortcuts.
- GitHub Actions CI: draft PRs run quick checks only; ready PRs add only the affected suites; single required **CI gate** check; gitleaks secrets scan; Composer and npm audits; pinned action SHAs.
- Documentation: README, CONTRIBUTING (sprint and CI rules), ADR-002, ADR-003 and ADR-005.

#### Changed

- Fonts are self-hosted (Inter via Fontsource) instead of fetched from a third-party CDN at build time.
- Feature tests run without Vite, so backend CI does not need a frontend build.
