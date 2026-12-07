<?php
/**
 * Textele în engleză ale Radarului Radiant, pe aceleași chei ca definiția în română
 * (întrebări și opțiuni după id). Se păstrează în definiție sub cheia „en”.
 * Nivelurile, zonele și regulile de calcul rămân cele din definiția în română.
 * Traducere de verificat de client (se editează din Administrare → Radarul).
 */
defined('RADIANT') || exit;

return [
    'review' => true,
    'title' => 'The Radiant Radar',
    'areas' => [
        'vanzari' => ['label' => 'Sales'],
        'livrare' => ['label' => 'Delivery and accountability'],
        'decizii' => ['label' => 'Decisions'],
        'masurare' => ['label' => 'Measuring results'],
    ],
    'level_labels' => [
        'Informal: relies on memory and on customer reactions',
        'Depends on specific people',
        'Partly organized, not checked regularly',
        'Organized and checked regularly',
    ],
    'intro' => [
        'title' => 'Two minutes on how your company actually runs',
        'text' => 'First a few facts about the company, then eight questions about what concretely happens in sales, delivery, decisions and measuring results. The result appears on screen right away. We don’t ask for your email address to show it.',
        'privacy' => 'Your answers stay in your browser until you choose to receive the report or to discuss the result. Only then do we show you what data is sent.',
    ],
    'finance_intro' => 'The figures help us calculate two simple reference points: net margin (net profit ÷ revenue) and revenue per employee. We don’t compare them with other companies and we don’t use them to judge how the company is managed. You can choose ranges or leave out any value.',
    'questions' => [
        'oferte_pas' => [
            'text' => [
                'default' => 'After a proposal is sent, who sets the next step and where is it written down?',
                'solo' => 'After you send a proposal, how do you set the next step and where do you write it down?',
                'department' => 'In your team, after a proposal is sent, who sets the next step and where is it written down?',
            ],
            'options' => [
                'a' => [
                    'label' => ['default' => 'No one in particular. We wait for the client to get back to us.', 'solo' => 'I don’t set a next step. I wait for the client to get back to me.'],
                    'observation' => 'You indicated that once a proposal is sent, no next step is set and everyone waits for the client to react.',
                    'check' => 'How many proposals sent last month got no reply, with no one following up on them?',
                    'action' => 'Take the proposals sent in the last 30 days. For each one, record in a single table the date it was sent, the person who follows up and the day they will do it.',
                ],
                'b' => [
                    'label' => ['default' => 'Each sales rep tracks their own proposals in their own way.', 'solo' => 'I note things wherever I can: in my planner, on my phone or in my head.'],
                    'observation' => ['default' => 'You indicated that proposals are tracked individually by each sales rep.', 'solo' => 'You indicated that following up on proposals depends on your own notes, kept in several places.'],
                    'check' => ['default' => 'If the rep who sent a proposal were away for a week, who would know what the client was promised and when they were due a call?', 'solo' => 'If you were away for a week, would anyone know which proposals you have open and what you promised those clients?'],
                    'action' => 'This week, review ten open proposals and count how many have a set date for the next contact.',
                ],
                'c' => [
                    'label' => 'We log them in a shared file, but not always with a date and an owner.',
                    'observation' => 'You indicated that proposals are logged in a shared place, but not every one has a date and an owner.',
                    'check' => 'How many of the proposals in the file have no scheduled action?',
                    'action' => 'Add two mandatory columns to the existing file: “Who follows up” and “By when”. Fill them in for every open proposal by Friday.',
                ],
                'd' => [
                    'label' => 'Every proposal has an owner and a date for the next contact, in a shared place.',
                    'observation' => 'You indicated that every proposal has an owner and a date for the next contact.',
                    'check' => 'How many proposals are past their set date without being updated?',
                    'action' => 'On Friday, review the proposals that are past their date and decide for each one: follow up, close or reschedule.',
                ],
            ],
        ],
        'oferte_situatie' => [
            'text' => [
                'default' => 'If you asked right now for the status of all open proposals, how long would it take to get it?',
                'solo' => 'If you wanted the list of your open proposals right now, how long would it take to get it?',
                'department' => 'If you asked right now for the status of your team’s open proposals, how long would it take to get it?',
            ],
            'options' => [
                'a' => [
                    'label' => ['default' => 'There is no such overview. I would have to ask each person.', 'solo' => 'I don’t have a list. I would have to search through emails and messages.'],
                    'observation' => 'You indicated that there is no overview of open proposals and that it would have to be put together from scratch.',
                    'check' => 'What is the total value of the proposals open right now, and how many are older than 30 days?',
                    'action' => 'Make a single list of all open proposals: client, value, date sent, next step. Keep it in one place that everyone who sells can see.',
                ],
                'b' => [
                    'label' => 'Within a few hours. Someone pulls it together from emails and messages.',
                    'observation' => 'You indicated that the status of proposals can only be obtained by collecting it manually from emails and messages.',
                    'check' => 'How much time a week does collecting this information take, and who does it?',
                    'action' => 'Set up a single place where every proposal is logged on the day it is sent. On Friday, compare the list with the proposals sent by email and add whatever is missing.',
                ],
                'c' => [
                    'label' => 'Within minutes, but the stages and values are not up to date.',
                    'observation' => 'You indicated that the list of proposals exists, but stages and values are not kept up to date.',
                    'check' => 'Who updates the list, and at what point in the week?',
                    'action' => 'Schedule a 20-minute weekly review of the proposal list and flag the proposals that are no longer real.',
                ],
                'd' => [
                    'label' => 'Immediately. It is up to date, with a stage and a value for every proposal.',
                    'observation' => 'You indicated that the status of proposals is available immediately and kept up to date.',
                    'check' => 'What percentage of the proposals sent in the last three months turned into contracts?',
                    'action' => 'Using the existing list, calculate how many proposals from the last three months became contracts and write down the main reason for the ones you lost.',
                ],
            ],
        ],
        'predare' => [
            'text' => [
                'default' => 'When a new client signs, how does the team find out what it has to deliver and by when?',
                'solo' => 'When a new client signs, how do you organize what you have to deliver and by when?',
                'department' => 'When a new client signs, how does your team find out what it has to deliver and by when?',
            ],
            'options' => [
                'a' => [
                    'label' => ['default' => 'I tell each person myself, one at a time.', 'solo' => 'I keep it all in my head and work on requests as they come in.'],
                    'observation' => ['default' => 'You indicated that the team learns what it has to deliver from your explanations, given to each person in turn.', 'solo' => 'You indicated that commitments to clients are kept in your head, not in a list.'],
                    'check' => 'What information about the last client you signed exists only in your head or in your conversations with that client?',
                    'action' => 'For the next client you sign, write a one-page handover sheet: what was sold, what was promised, who is responsible and the deadlines.',
                ],
                'b' => [
                    'label' => 'Through conversations and forwarded emails. Details get clarified along the way.',
                    'observation' => 'You indicated that handover happens through conversations and forwarded emails, and details get clarified along the way.',
                    'check' => 'On the last three projects, what was only clarified after delivery had started, and how much time did that cost?',
                    'action' => 'List the questions that were clarified “along the way” on the last three projects. Turn that list into a handover sheet for the next client.',
                ],
                'c' => [
                    'label' => 'We have a handover meeting or document, but not for every client.',
                    'observation' => 'You indicated that a handover exists, but it doesn’t happen for every client.',
                    'check' => 'For which clients is the handover skipped, and what problems show up with them afterwards?',
                    'action' => 'Set the rule: no project starts without a completed handover sheet. On Friday, count how many new projects have one.',
                ],
                'd' => [
                    'label' => 'There is a standard handover: what was sold, who is responsible for each part and the deadlines.',
                    'observation' => 'You indicated that there is a standard handover for every new client.',
                    'check' => 'What question do clients ask most often in the first month, even though the answer should be in the handover?',
                    'action' => 'Add the answer to clients’ most frequent first-month question to the handover sheet.',
                ],
            ],
        ],
        'intarziere' => [
            'text' => 'When a delivery runs late, who notices first?',
            'options' => [
                'a' => [
                    'label' => 'The client, when they call to ask.',
                    'observation' => 'You indicated that delays are usually noticed by the client before the team.',
                    'check' => 'Which deliveries are due in the next two weeks, and who confirms they will be on time?',
                    'action' => 'List the deliveries due in the next 14 days. For each one, ask for a written confirmation: “on time” or “at risk”, with the reason.',
                ],
                'b' => [
                    'label' => ['default' => 'I do, when I check on my own initiative.', 'solo' => 'I do, when I realize I’m running out of time.'],
                    'observation' => ['default' => 'You indicated that delays are discovered when you check on your own initiative.', 'solo' => 'You indicated that delays only become visible when the remaining time is no longer enough.'],
                    'check' => ['default' => 'What would happen to deliveries if you didn’t check anything for a week?', 'solo' => 'How many commitments do you have right now, and which deadline is closest?'],
                    'action' => 'Set a fixed day each week to review deliveries in progress, with a short list: deadline, stage, risk. If you work with a team, each owner fills in their rows beforehand.',
                ],
                'c' => [
                    'label' => 'The project owner, but without a fixed point for checking.',
                    'observation' => 'You indicated that the owner notices delays, but without a fixed point for checking.',
                    'check' => 'How many days before the deadline do you usually find out that a delivery will be late?',
                    'action' => 'Introduce a short check halfway to each deadline. The owner confirms “on schedule” or proposes a solution while there is still time.',
                ],
                'd' => [
                    'label' => 'The owner, in a scheduled check, before the client finds out.',
                    'observation' => 'You indicated that delays are spotted in scheduled checks, before the client notices.',
                    'check' => 'What cause comes up most often in the delays that get flagged?',
                    'action' => 'Write down the cause of every delay in the last month and pick a single one to eliminate next month.',
                ],
            ],
        ],
        'exceptii' => [
            'text' => [
                'default' => 'The last price discount or payment-term exception: who approved it?',
                'solo' => 'The last price discount or payment-term exception: what rule did you grant it under?',
                'department' => 'The last discount or exception granted in your team: who approved it?',
            ],
            'options' => [
                'a' => [
                    'label' => ['default' => 'I approve every exception, however small.', 'solo' => 'I decided on the spot, case by case.'],
                    'observation' => ['default' => 'You indicated that every price or payment exception comes to you for approval.', 'solo' => 'You indicated that discounts and exceptions are decided on the spot, case by case.'],
                    'check' => ['default' => 'How many approval requests did you get last week, and how many could have been decided by a simple rule?', 'solo' => 'What discounts did you grant last month, and what did you get in return for each one?'],
                    'action' => ['default' => 'For five working days, write down every exception that reaches you. At the end, write a limit: up to where the team decides on its own and from what amount you step in.', 'solo' => 'Write three rules for exceptions: the maximum discount, the longest payment term and what you ask for in return. Apply them to the next requests.'],
                ],
                'b' => [
                    'label' => ['default' => 'Almost all of them come to me, because there are no written limits.', 'solo' => 'I have a few rules in my head, but I haven’t written them down.'],
                    'observation' => ['default' => 'You indicated that almost every exception comes to you, because there are no written limits.', 'solo' => 'You indicated that you have rules for exceptions, but they aren’t written down.'],
                    'check' => 'What limits do you already apply in your head without them being written down or communicated?',
                    'action' => 'Write down on one page the rules you already apply: the maximum discount, the longest payment term, who can approve. Test them for a week on real requests.',
                ],
                'c' => [
                    'label' => ['default' => 'There are limits, but they are often exceeded without discussion.', 'solo' => 'I have written rules, but I often make exceptions.'],
                    'observation' => ['default' => 'You indicated that limits for exceptions exist, but they are often exceeded without discussion.', 'solo' => 'You indicated that the rules for exceptions are written down, but not applied consistently.'],
                    'check' => 'Which exceptions went over the limit last month, and what did they bring in return?',
                    'action' => 'Review last month’s exceptions. For each one that went over the limit, decide whether the limit should change or be enforced, and communicate the decision.',
                ],
                'd' => [
                    'label' => ['default' => 'There are written limits. Up to them the team decides; beyond them, I do.', 'solo' => 'I have written rules and I stick to them.'],
                    'observation' => 'You indicated that exceptions are decided according to written limits that are respected.',
                    'check' => 'When were the limits last reviewed against current prices and costs?',
                    'action' => 'Compare the current limits with the costs of the last three months and adjust them if the margin has changed.',
                ],
            ],
        ],
        'sedinte' => [
            'text' => [
                'default' => 'What happens to a decision made in a meeting?',
                'solo' => 'What happens to a decision made in a conversation with a collaborator or a client?',
            ],
            'options' => [
                'a' => [
                    'label' => 'It stays in the memory of those who were there.',
                    'observation' => 'You indicated that decisions stay in the memory of those who were there.',
                    'check' => 'Which decisions from the last month had to be made a second time?',
                    'action' => 'At the next meeting, write down every decision on the spot, with an owner and a deadline. Send the list to the participants the same day.',
                ],
                'b' => [
                    'label' => 'Whoever remembers writes it down. The owner isn’t always clear.',
                    'observation' => 'You indicated that decisions are written down occasionally and the owner isn’t always clear.',
                    'check' => 'For the last five important decisions, could anyone on the team say who is responsible for them?',
                    'action' => 'Appoint one person to record decisions at every meeting, in the same document. Each line has three fields: what was decided, who is responsible, by when.',
                ],
                'c' => [
                    'label' => 'It is written down with an owner, but not checked at the next meeting.',
                    'observation' => 'You indicated that decisions are written down with an owner, but not checked afterwards.',
                    'check' => 'How many decisions from the last four meetings have actually been carried out?',
                    'action' => 'Start the next meeting with five minutes reviewing previous decisions: done, delayed or dropped, each with a reason.',
                ],
                'd' => [
                    'label' => 'It is written down with an owner and a deadline and checked at the next meeting.',
                    'observation' => 'You indicated that decisions are written down and checked at the next meeting.',
                    'check' => 'Which decisions have been postponed for at least three meetings?',
                    'action' => 'Take the decisions postponed three times or more and close them: either assign resources to them or drop them explicitly.',
                ],
            ],
        ],
        'luna' => [
            'text' => [
                'default' => 'How do you find out whether this month is going better or worse than last month?',
                'department' => 'How do you find out whether your division is having a better or weaker month than last month?',
            ],
            'options' => [
                'a' => [
                    'label' => 'From the bank statement and a general feeling.',
                    'observation' => 'You indicated that the month’s progress is judged from the bank statement and a general feeling.',
                    'check' => 'What three figures, seen on Monday morning, would tell you how the week is going?',
                    'action' => 'Choose three simple indicators, for example proposals sent, sales closed and cash collected. Record them every Friday for four weeks, in the same table.',
                ],
                'b' => [
                    'label' => 'From the accountant’s reports, after the month is closed.',
                    'observation' => 'You indicated that the month’s results become visible from the accounting reports, after the month is closed.',
                    'check' => 'How many days after the month ends do you see the result, and what can you still correct at that point?',
                    'action' => 'Choose two indicators you can see weekly without the accountant, for example invoiced sales and new proposals. Record them every Friday.',
                ],
                'c' => [
                    'label' => 'From a few indicators we track, but not every week.',
                    'observation' => 'You indicated that indicators exist, but they aren’t tracked regularly.',
                    'check' => 'Which indicator, tracked weekly, would have shown you the last major problem earlier?',
                    'action' => 'Set a fixed 15-minute weekly slot for indicators and decide who updates them before the meeting.',
                ],
                'd' => [
                    'label' => 'From a few agreed indicators, reviewed weekly, each with an owner.',
                    'observation' => 'You indicated that you track agreed indicators weekly, each with an owner.',
                    'check' => 'Which of the indicators last triggered a concrete decision?',
                    'action' => 'For each indicator, write down the threshold at which the team acts and what it concretely does when that threshold is reached.',
                ],
            ],
        ],
        'rezultat_saptamana' => [
            'text' => [
                'default' => 'Does every person on the team know what result they need to achieve this week?',
                'solo' => 'Do you have a clear result set for this week, not just a to-do list?',
                'department' => 'Does every person on your team know what result they need to achieve this week?',
            ],
            'options' => [
                'a' => [
                    'label' => ['default' => 'No. They find out along the way what needs doing.', 'solo' => 'No. I work on whatever comes up.'],
                    'observation' => ['default' => 'You indicated that the team finds out along the way what it has to do, without a set weekly result.', 'solo' => 'You indicated that the week is organized around whatever comes up, without a set result.'],
                    'check' => ['default' => 'If you asked three people on the team right now what the most important result of the week is, would they give the same answer?', 'solo' => 'What was the most important result of last week, and did you choose it or did it come from emergencies?'],
                    'action' => ['default' => 'On Monday morning, set a single measurable result for the week for each person. On Friday, review together what was achieved.', 'solo' => 'On Monday morning, write down a single measurable result for the week. On Friday, check whether you achieved it and what got in the way.'],
                ],
                'b' => [
                    'label' => ['default' => 'They know their tasks, but not the expected result.', 'solo' => 'I have a to-do list, but not a clear result.'],
                    'observation' => ['default' => 'You indicated that people know their tasks, but not the expected result.', 'solo' => 'You indicated that you work from a to-do list, without a clear result for the week.'],
                    'check' => 'Which of last week’s tasks were completed without changing any result?',
                    'action' => 'Next to each important task of the week, write the result it produces. Drop one that doesn’t produce any.',
                ],
                'c' => [
                    'label' => ['default' => 'The leaders know the goals. The rest of the team, less so.', 'solo' => 'I know the result, but my collaborators don’t.'],
                    'observation' => ['default' => 'You indicated that the goals are known to the leaders, but not to the whole team.', 'solo' => 'You indicated that the week’s result is clear to you, but not to your collaborators.'],
                    'check' => 'Where can someone on the team see the week’s result and how close they are to it?',
                    'action' => 'Post the week’s goals in a shared place and update them twice a week, at the same time.',
                ],
                'd' => [
                    'label' => ['default' => 'Everyone has a clear result and can see it in a shared place.', 'solo' => 'Yes. I have a clear result and check it at the end of the week.'],
                    'observation' => 'You indicated that the week’s result is clear and visible.',
                    'check' => 'In how many of the last eight weeks was the set result achieved?',
                    'action' => 'For the last eight weeks, note whether the result was achieved. Look for what the missed weeks had in common.',
                ],
            ],
        ],
    ],
    'fallback' => [
        'observation' => 'Your answers describe practices that are already organized and checked in all four areas.',
        'check' => 'What indicator would show the team that things are starting to go off track before the problem lands back on your desk?',
        'action' => 'Choose one early-warning indicator for each area and set the threshold at which the team acts without waiting for you.',
    ],
    'unknown_note' => 'You answered “I don’t know” to several questions. That is the first thing to check: if you don’t know, the team probably doesn’t have a shared answer either.',
];
