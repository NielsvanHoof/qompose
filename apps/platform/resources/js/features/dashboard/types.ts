/** Firm-wide queue counts. */
export type WorkspaceDashboardMetrics =
    App.Reporting.Data.Dashboard.DashboardMetricsData;

/** The signed-in user's own queue — deferred, never cached. */
export type DashboardMyWork = App.Reporting.Data.Dashboard.DashboardMyWorkData;

/** One dated dossier on the personal agenda. */
export type DashboardAgendaItem =
    App.Reporting.Data.Dashboard.DashboardAgendaItemData;

/** Clients who have stalled: never opened, gone quiet, or link expiring. */
export type DashboardFollowUpSignals =
    App.Reporting.Data.Dashboard.DashboardFollowUpSignalsData;

/** One dossier inside a follow-up group. */
export type DashboardFollowUpItem =
    App.Reporting.Data.Dashboard.DashboardFollowUpItemData;

/** Failed and stuck background runs. */
export type DashboardProcessingHealth =
    App.Reporting.Data.Dashboard.DashboardProcessingHealthData;

/** One weekly bucket of documents received. */
export type DashboardTrendPoint =
    App.Reporting.Data.Dashboard.DashboardTrendPointData;
