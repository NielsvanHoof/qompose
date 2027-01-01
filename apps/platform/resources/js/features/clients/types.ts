/** Client row for the clients index page. */
export type ClientSummary = App.Clients.Data.ClientIndexRowData;

export type ClientDetails = App.Clients.Data.ClientSummaryData;

export type EditableClient = Pick<ClientDetails, 'id' | 'name' | 'email'> & {
    locale: string | null;
};

export type ArchivedClientSummary = App.Clients.Data.ArchivedClientRowData;
