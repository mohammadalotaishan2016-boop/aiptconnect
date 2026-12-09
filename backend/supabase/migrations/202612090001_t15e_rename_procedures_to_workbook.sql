-- T15e: align two Trademark catalog procedure names with the fee workbook headers so the
-- fee rebuild prices them. Matched by id and old name, so re-running is a no-op.
-- Requirements link by procedure_id and are unaffected. Old quotations keep their printed names.
begin;

update public.procedures
set description = 'Recordal of Assignment',
    detail_text = case when detail_text = 'Recording of Assignment' then 'Recordal of Assignment' else detail_text end
where id = 'b199283c-602a-4d09-b287-8bc83710388b'
  and description = 'Recording of Assignment'
  and deleted_at is null;

update public.procedures
set description = 'Change of Name or Address',
    detail_text = case when detail_text = 'Change of Name/Address' then 'Change of Name or Address' else detail_text end
where id = 'cc13828a-249c-46f4-a731-e61e3e905bf8'
  and description = 'Change of Name/Address'
  and deleted_at is null;

commit;
