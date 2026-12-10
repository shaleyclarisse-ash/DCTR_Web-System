# Proposed system context diagram

Chapter 5 · System design · Reviewer Comment [23]

**Figure 1. System context of the Integrated Web-Based School and Driving Training Management System.**

```mermaid
%%{init: {'theme':'base','themeVariables':{'background':'#ffffff','primaryColor':'#ffffff','primaryTextColor':'#142638','primaryBorderColor':'#264559','lineColor':'#38505c','edgeLabelBackground':'#ffffff','fontFamily':'Arial, sans-serif','fontSize':'15px'},'themeCSS':'svg { background-color: white; }','flowchart':{'curve':'linear','htmlLabels':true,'nodeSpacing':15,'rankSpacing':38,'useMaxWidth':true}}}%%
flowchart LR
    P0(["0<br/>Integrated Web-Based School and<br/>Driving Training Management System"]):::proc
    E01a["E01 · Public visitor"]:::actor
    E01b["E01 · Public visitor"]:::actor
    E01a -->|"C01i · School or sign-in page<br/>request"| P0
    P0 -->|"C01o · School information and<br/>sign-in form"| E01b
    E02a["E02 · Administrator"]:::actor
    E02b["E02 · Administrator"]:::actor
    E02a -->|"C02i · Access settings and<br/>operational instructions"| P0
    P0 -->|"C02o · Access decisions and<br/>operational results"| E02b
    E03a["E03 · Registrar"]:::actor
    E03b["E03 · Registrar"]:::actor
    E03a -->|"C03i · Review decisions and report<br/>selections"| P0
    P0 -->|"C03o · Review queues and staff<br/>review exports"| E03b
    E04a["E04 · SHS staff"]:::actor
    E04b["E04 · SHS staff"]:::actor
    E04a -->|"C04i · SHS records and service<br/>requests"| P0
    P0 -->|"C04o · SHS rosters, timetables and<br/>reports"| E04b
    E05a["E05 · SHS teacher"]:::actor
    E05b["E05 · SHS teacher"]:::actor
    E05a -->|"C05i · Class marks, grades and<br/>notice text"| P0
    P0 -->|"C05o · Class rosters, timetables<br/>and SF2"| E05b
    E06a["E06 · Driving school staff"]:::actor
    E06b["E06 · Driving school staff"]:::actor
    E06a -->|"C06i · Training records and<br/>manual LTMS status"| P0
    P0 -->|"C06o · Bookings, progress and<br/>certificate history"| E06b
    E07a["E07 · Driving instructor"]:::actor
    E07b["E07 · Driving instructor"]:::actor
    E07a -->|"C07i · Session outcomes and portal<br/>selections"| P0
    P0 -->|"C07o · Assigned bookings and<br/>session history"| E07b
    E08a["E08 · SHS student"]:::actor
    E08b["E08 · SHS student"]:::actor
    E08a -->|"C08i · Student portal selections"| P0
    P0 -->|"C08o · Own grades, timetable and<br/>payment history"| E08b
    E09a["E09 · Driving trainee"]:::actor
    E09b["E09 · Driving trainee"]:::actor
    E09a -->|"C09i · Trainee portal selections"| P0
    P0 -->|"C09o · Own bookings, progress and<br/>payments"| E09b
    E10a["E10 · Cashier"]:::actor
    E10b["E10 · Cashier"]:::actor
    E10a -->|"C10i · Charge, receipt and<br/>reconciliation data"| P0
    P0 -->|"C10o · Receipts, balances and<br/>reconciliation results"| E10b
    E11a["E11 · Audit reviewer"]:::actor
    E11b["E11 · Audit reviewer"]:::actor
    E11a -->|"C11i · Audit filters and export<br/>selection"| P0
    P0 -->|"C11o · Filtered audit history and<br/>CSV"| E11b
    E12a["E12 · Google identity provider"]:::actor
    E12b["E12 · Google identity provider"]:::actor
    E12a -->|"C12i · OAuth response and provider<br/>identity"| P0
    P0 -->|"C12o · OAuth authorization and<br/>identity requests"| E12b
    classDef actor fill:#fff,stroke:#34495e,color:#102333
    classDef proc fill:#eaf4fa,stroke:#264b64,color:#102333,stroke-width:2px
    classDef data fill:#f3f6f5,stroke:#426057,color:#102333
```

## Chapter 5 description

Figure 1 places the school’s web application at the center of the information exchange. The school offices supply registrations, academic and training records, schedules, collections, documents and review decisions. The application returns the records and decisions each office needs to conduct its work. Teachers and instructors supply evidence from their assigned classes or sessions. Students and trainees retrieve the resulting information through their linked accounts. For example, the instructor supplies actual training minutes, the registrar verifies attendance, and the trainee receives the resulting progress record.

The boundary follows the software. Staff are external entities because they enter information into the application and receive its outputs. A person holding two appointments appears in the capacity used for the transaction. A public visitor may request school information before signing in. Google appears only for the configured sign-in or account-linking exchange. DepEd and LTO review files leave the system through authorized staff. Any later submission by those staff takes place outside this boundary.

## Reading the figure

Read from left to right. Each rectangle on the right repeats the same entity identifier as the corresponding source on the left. There is one Process 0. Each C-number denotes a bundle for one external entity. The suffix **i** means into the system and **o** means out of it. Labels name the principal contents. For all ten account roles the bundle also includes sign-in and workspace exchanges, the personal inbox and its read acknowledgements. For example, C06i includes a driving staff member’s manual encoding-status entry and C06o includes the resulting certificate history.

The [flow dictionary](DFD_DATA_FLOW_DICTIONARY.md) itemizes each bundle by receiving or producing process. The [balancing matrix](DFD_VALIDATION_REPORT.md) traces every arrow to Level 1. Entity definitions and authorization limits appear in the [external entity register](DFD_EXTERNAL_ENTITIES.md).
