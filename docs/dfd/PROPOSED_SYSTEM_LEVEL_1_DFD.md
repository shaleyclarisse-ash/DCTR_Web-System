# Proposed system Level 1 data flow diagram

Chapter 5 · Decomposition of Process 0 · Reviewer Comment [23]

**Figure 2a. External exchanges and data stores of the ten Level 1 processes.** Read each row from left to right. Rectangles identify external entities, rounded nodes identify processes and cylinders identify stores. Multiple identifiers inside one symbol share the direction of the arrow. Each identifier still denotes the same entity or store wherever it appears. For instance, in row 7 a file may travel from D8 to process 7.0 and then to an authorized recipient. Review metadata follows its own path from 7.0 to D7.

```mermaid
%%{init: {'theme':'base','themeVariables':{'background':'#ffffff','primaryColor':'#ffffff','primaryTextColor':'#142638','primaryBorderColor':'#264559','lineColor':'#38505c','edgeLabelBackground':'#ffffff','fontFamily':'Arial, sans-serif','fontSize':'15px'},'themeCSS':'svg { background-color: white; }','flowchart':{'curve':'linear','htmlLabels':true,'nodeSpacing':15,'rankSpacing':38,'useMaxWidth':true}}}%%
flowchart LR
    Source1["E01–E12"]:::actor
    Recipient1["E01–E12"]:::actor
    P1(["1.0<br/>Manage accounts and<br/>authorize access"]):::proc
    Source1 -->|"L1i · Page requests, account<br/>and OAuth data"| P1
    P1 -->|"L1o · School pages, access results<br/>and OAuth requests"| Recipient1
    R1[("D1 · D2 · D3")]:::data
    R1 -->|"Account and profile<br/>references"| P1
    W1[("D1 · D2 · D3")]:::data
    P1 -->|"Account, grant and profile<br/>updates"| W1
    Source2["E02 · E03 · E04 · E06"]:::actor
    Recipient2["E02 · E03 · E04 · E06"]:::actor
    P2(["2.0<br/>Register learners and<br/>reconcile identities"]):::proc
    Source2 -->|"L2i · Registration and correction<br/>data"| P2
    P2 -->|"L2o · Profiles and review results"| Recipient2
    R2[("D2 · D3 · D4 · D6 · D7")]:::data
    R2 -->|"Identity evidence and<br/>linked history"| P2
    W2[("D2")]:::data
    P2 -->|"Profiles, matches and<br/>corrections"| W2
    Source3["E02 · E03 · E04 · E05<br/>· E08"]:::actor
    Recipient3["E02 · E03 · E04 · E05<br/>· E08"]:::actor
    P3(["3.0<br/>Manage SHS enrollment and<br/>academic records"]):::proc
    Source3 -->|"L3i · Enrollment, attendance and<br/>grade data"| P3
    P3 -->|"L3o · Rosters, grade sheets and<br/>review status"| Recipient3
    R3[("D1 · D2 · D3 · D5")]:::data
    R3 -->|"Learner, curriculum and<br/>class records"| P3
    W3[("D3")]:::data
    P3 -->|"Term, enrollment, grade and<br/>attendance records"| W3
    Source4["E02 · E03 · E06 · E07<br/>· E09"]:::actor
    Recipient4["E02 · E03 · E06 · E07<br/>· E09"]:::actor
    P4(["4.0<br/>Manage driving enrollment<br/>and training outcomes"]):::proc
    Source4 -->|"L4i · Course, attendance and<br/>assessment data"| P4
    P4 -->|"L4o · Progress and certification<br/>records"| Recipient4
    R4[("D2 · D4 · D5 · D6")]:::data
    R4 -->|"Course, learner and session<br/>evidence"| P4
    W4[("D4 · D5")]:::data
    P4 -->|"Enrollments, outcomes and<br/>certification"| W4
    Source5["E02 · E04 · E05 · E06<br/>· E07 · E08 · E09"]:::actor
    Recipient5["E02 · E04 · E05 · E06<br/>· E07 · E08 · E09"]:::actor
    P5(["5.0<br/>Schedule classes and<br/>driving sessions"]):::proc
    Source5 -->|"L5i · Booking criteria and<br/>timetable selections"| P5
    P5 -->|"L5o · Availability, conflicts and<br/>timetables"| Recipient5
    R5[("D1 · D2 · D3 · D4 · D5")]:::data
    R5 -->|"Resources, rosters and<br/>bookings"| P5
    W5[("D5")]:::data
    P5 -->|"Assignments and<br/>reservations"| W5
    Source6["E02 · E08 · E09 · E10"]:::actor
    Recipient6["E02 · E08 · E09 · E10"]:::actor
    P6(["6.0<br/>Assess fees and reconcile<br/>payments"]):::proc
    Source6 -->|"L6i · Financial entries and<br/>account selections"| P6
    P6 -->|"L6o · Receipts, balances and<br/>review results"| Recipient6
    R6[("D1 · D2 · D3 · D4 · D6")]:::data
    R6 -->|"Learner, fee and ledger<br/>records"| P6
    W6[("D6")]:::data
    P6 -->|"Receipt, allocation and<br/>drawer records"| W6
    Source7["E02 · E03 · E04 · E06"]:::actor
    Recipient7["E02 · E03 · E04 · E06"]:::actor
    P7(["7.0<br/>Maintain documents and<br/>review requirements"]):::proc
    Source7 -->|"L7i · Files, requirement titles<br/>and review decisions"| P7
    P7 -->|"L7o · Documents and submission<br/>status"| Recipient7
    R7[("D1 · D2 · D7 · D8")]:::data
    R7 -->|"Owner, submission record<br/>and file"| P7
    W7[("D7 · D8")]:::data
    P7 -->|"Requirement, decision and<br/>file"| W7
    Source8["E02–E11"]:::actor
    Recipient8["E02–E11"]:::actor
    P8(["8.0<br/>Publish announcements and<br/>deliver notices"]):::proc
    Source8 -->|"L8i · Messages, audience and<br/>inbox selections"| P8
    P8 -->|"L8o · Bulletins, notices and read<br/>status"| Recipient8
    R8[("D1 · D2 · D3 · D4 · D5<br/>· D9")]:::data
    R8 -->|"Audience, assignments and<br/>notice history"| P8
    W8[("D9")]:::data
    P8 -->|"Bulletins, notices and read<br/>times"| W8
    Source9["E02 · E03 · E04 · E05<br/>· E06"]:::actor
    Recipient9["E02 · E03 · E04 · E05<br/>· E06"]:::actor
    P9(["9.0<br/>Generate reports and<br/>summaries"]):::proc
    Source9 -->|"L9i · Report criteria and export<br/>selections"| P9
    P9 -->|"L9o · Dashboards, reports and<br/>review files"| Recipient9
    R9[("D1 · D2 · D3 · D4 · D5<br/>· D6 · D9")]:::data
    R9 -->|"Academic, training and<br/>financial records"| P9
    Source10["E11"]:::actor
    Recipient10["E11"]:::actor
    P10(["10.0<br/>Record and review audit<br/>history"]):::proc
    Source10 -->|"L10i · Audit criteria and export<br/>selection"| P10
    P10 -->|"L10o · Audit history and CSV"| Recipient10
    R10[("D10")]:::data
    R10 -->|"Logged events"| P10
    W10[("D10")]:::data
    P10 -->|"Audit entries"| W10
    classDef actor fill:#fff,stroke:#34495e,color:#102333
    classDef proc fill:#eaf4fa,stroke:#264b64,color:#102333,stroke-width:2px
    classDef data fill:#f3f6f5,stroke:#426057,color:#102333
```

**Entity key.** E01 Public visitor · E02 Administrator · E03 Registrar · E04 SHS staff · E05 SHS teacher · E06 Driving school staff · E07 Driving instructor · E08 SHS student · E09 Driving trainee · E10 Cashier · E11 Audit reviewer · E12 Google identity provider.

**Store key.** D1 Accounts and access rights · D2 Learner identities and registrations · D3 SHS academic records · D4 Driving enrollments and outcomes · D5 Scheduling resources and bookings · D6 Learner accounts and financial ledger · D7 Document register · D8 Document files · D9 Announcements and notices · D10 Audit history.

Figures 2b and 2c complete the same Level 1 diagram by showing the data passed between its processes. Numbered processes repeated in these panels refer to their original symbols in Figure 2a. An exchange can occur within one Laravel request or transaction.

**Figure 2b. Registration, billing, scheduling and notice exchanges.**

```mermaid
%%{init: {'theme':'base','themeVariables':{'background':'#ffffff','primaryColor':'#ffffff','primaryTextColor':'#142638','primaryBorderColor':'#264559','lineColor':'#38505c','edgeLabelBackground':'#ffffff','fontFamily':'Arial, sans-serif','fontSize':'15px'},'themeCSS':'svg { background-color: white; }','flowchart':{'curve':'linear','htmlLabels':true,'nodeSpacing':15,'rankSpacing':38,'useMaxWidth':true}}}%%
flowchart LR
    P2(["2.0<br/>Register learners and<br/>reconcile identities"]):::proc
    P1(["1.0<br/>Manage accounts and<br/>authorize access"]):::proc
    P4(["4.0<br/>Manage driving enrollment<br/>and training outcomes"]):::proc
    P3(["3.0<br/>Manage SHS enrollment and<br/>academic records"]):::proc
    P6(["6.0<br/>Assess fees and reconcile<br/>payments"]):::proc
    P5(["5.0<br/>Schedule classes and<br/>driving sessions"]):::proc
    P8(["8.0<br/>Publish announcements and<br/>deliver notices"]):::proc
    P2 -->|"H01 · Portal account request"| P1
    P4 -->|"H02 · Driving applicant details"| P2
    P3 -->|"H03 · SHS tuition assessment"| P6
    P4 -->|"H04 · Driving course assessment"| P6
    P4 -->|"H05 · Batch roster and lecture<br/>assignment"| P5
    P5 -->|"H06 · Booking and attendance-slot<br/>changes"| P4
    P5 -->|"H07 · Schedule change details"| P8
    P4 -->|"H08 · Session cancellation change"| P8
    classDef actor fill:#fff,stroke:#34495e,color:#102333
    classDef proc fill:#eaf4fa,stroke:#264b64,color:#102333,stroke-width:2px
    classDef data fill:#f3f6f5,stroke:#426057,color:#102333
```

**Figure 2c. Events received by the accountability process.** Database-triggered inputs depend on the driver used for the deployment.

```mermaid
%%{init: {'theme':'base','themeVariables':{'background':'#ffffff','primaryColor':'#ffffff','primaryTextColor':'#142638','primaryBorderColor':'#264559','lineColor':'#38505c','edgeLabelBackground':'#ffffff','fontFamily':'Arial, sans-serif','fontSize':'15px'},'themeCSS':'svg { background-color: white; }','flowchart':{'curve':'linear','htmlLabels':true,'nodeSpacing':15,'rankSpacing':38,'useMaxWidth':true}}}%%
flowchart LR
    P1(["1.0<br/>Manage accounts and<br/>authorize access"]):::proc
    P10(["10.0<br/>Record and review audit<br/>history"]):::proc
    P2(["2.0<br/>Register learners and<br/>reconcile identities"]):::proc
    P3(["3.0<br/>Manage SHS enrollment and<br/>academic records"]):::proc
    P4(["4.0<br/>Manage driving enrollment<br/>and training outcomes"]):::proc
    P6(["6.0<br/>Assess fees and reconcile<br/>payments"]):::proc
    P7(["7.0<br/>Maintain documents and<br/>review requirements"]):::proc
    P9(["9.0<br/>Generate reports and<br/>summaries"]):::proc
    P1 -->|"H09 · Account and grant changes"| P10
    P2 -->|"H10 · Identity change details"| P10
    P3 -->|"H11 · Quarterly grade changes"| P10
    P4 -->|"H12 · Assessment and certificate<br/>events"| P10
    P6 -->|"H13 · Ledger and adjustment<br/>events"| P10
    P7 -->|"H14 · Authorized file download"| P10
    P9 -->|"H15 · Authorized report export"| P10
    classDef actor fill:#fff,stroke:#34495e,color:#102333
    classDef proc fill:#eaf4fa,stroke:#264b64,color:#102333,stroke-width:2px
    classDef data fill:#f3f6f5,stroke:#426057,color:#102333
```

## Chapter 5 description

Figure 2 decomposes the system according to the responsibilities of its users. Process 1.0 establishes the account and active workspace. Process 2.0 reconciles the learner’s identity across departments, while each department retains its own enrollment history. Process 3.0 maintains SHS academic records. Process 4.0 records driving enrollment, verified training time, assessments and certificate history. Both departments use process 5.0 to test the availability of people and facilities before committing a booking. A trainee’s preferred date is available during planning. A confirmed booking is represented by a dated session.

Enrollment supplies process 6.0 with the basis for a charge. A payment becomes a distinct receipt and its allocations determine which charges it settles. Process 7.0 connects a learner’s requirement to an uploaded file and its review decision. Process 8.0 uses audience, recipient or assignment information to deliver the appropriate communication. Process 9.0 derives reports from the stored operational records, including staff review extracts for manual regulatory work. Process 10.0 records selected changes and authorized exports so that an assigned reviewer can trace an action to its source.

Each L-number in Figure 2a names a process’s external input or output bundle. The [flow dictionary](DFD_DATA_FLOW_DICTIONARY.md) specifies the participating entity and the data it may send or receive. The [process specifications](DFD_PROCESS_SPECIFICATIONS.md) distinguish reads from writes and identify the corresponding business tables. The [balancing matrix](DFD_VALIDATION_REPORT.md) compares these exchanges with Figure 1.
