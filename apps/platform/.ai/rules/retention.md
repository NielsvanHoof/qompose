---
paths:
  - 'app/Platform/Actions/Retention/**'
  - 'app/Platform/Actions/DataSubject/**'
---

# Retention

## Purge records its files before the cascade delete
A forceDelete cascades to audio_recordings, uploaded_documents and dossier_exports, taking the only record of their disk and path with it. PurgeExpiredDossierAction therefore writes every file to `pending_file_deletions` inside the purge transaction, and DeletePendingFilesAction removes the blobs after commit. A row is cleared only when storage confirms the delete; `retention:purge-legal` retries what is left. New file columns on a dossier's children must be added to recordPendingFiles(). It works on disk and path alone, so DocumentProcessing and AudioProcessing stay uncoupled. Data-subject export archives go through DetachDataSubjectArchivesAction, shared by erasure, `retention:prune-data-subject-exports` and the client purge (deleting a client cascades to its requests).
