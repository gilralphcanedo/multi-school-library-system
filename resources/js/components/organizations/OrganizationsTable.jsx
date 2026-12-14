import { useCallback, useEffect, useState } from 'react';
import {
  Alert,
  Box,
  Chip,
  Paper,
  Skeleton,
  Stack,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TablePagination,
  TableRow,
  Typography,
  alpha,
} from '@mui/material';

const formatDate = (isoString) => {
  if (!isoString) return '—';
  const date = new Date(isoString);
  if (Number.isNaN(date.getTime())) return isoString;

  return new Intl.DateTimeFormat('en-US', {
    month: 'short',
    day: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hour12: true,
    timeZone: 'UTC',
  }).format(date);
};

const OrganizationsTable = ({
  apiUrl = '/api/v1/organizations',
  search = '',
  refreshKey = 0,
}) => {
  const [rows, setRows] = useState([]);
  const [total, setTotal] = useState(0);
  const [page, setPage] = useState(0);
  const [rowsPerPage, setRowsPerPage] = useState(10);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  const fetchOrganizations = useCallback(async () => {
    setLoading(true);
    setError(null);

    try {
      const params = new URLSearchParams({
        page: String(page + 1),
        per_page: String(rowsPerPage),
      });

      if (search.trim()) {
        params.set('search', search.trim());
      }

      const response = await fetch(`${apiUrl}?${params.toString()}`, {
        headers: {
          Accept: 'application/json',
        },
      });

      if (!response.ok) {
        throw new Error(`Failed to fetch organizations (HTTP ${response.status})`);
      }

      const payload = await response.json();
      setRows(Array.isArray(payload.data) ? payload.data : []);
      setTotal(payload.meta?.total ?? payload.data?.length ?? 0);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Unable to load organizations.');
    } finally {
      setLoading(false);
    }
  }, [apiUrl, page, rowsPerPage, search]);

  useEffect(() => {
    fetchOrganizations();
  }, [fetchOrganizations, refreshKey]);

  useEffect(() => {
    setPage(0);
  }, [search]);

  return (
    <Paper
      elevation={0}
      sx={(theme) => ({
        border: `1px solid ${theme.palette.divider}`,
        borderRadius: 3,
        overflow: 'hidden',
        bgcolor: 'background.paper',
      })}
    >
      <Stack
        sx={(theme) => ({
          px: 3,
          py: 2,
          borderBottom: `1px solid ${theme.palette.divider}`,
          flexDirection: 'row',
          alignItems: 'center',
          justifyContent: 'space-between'
        })}
      >
        <Typography variant="subtitle1" fontWeight={600}>
          Organizations
        </Typography>
        <Chip
          label={`${total} total`}
          size="small"
          sx={{ fontWeight: 500 }}
        />
      </Stack>

      {error && (
        <Box sx={{ p: 2 }}>
          <Alert severity="error" sx={{ borderRadius: 2 }}>
            {error}
          </Alert>
        </Box>
      )}

      <TableContainer>
        <Table sx={{ minWidth: 640 }}>
          <TableHead>
          <TableRow
              sx={(theme) => ({
                bgcolor: theme.palette.mode === 'dark' ? '#18181b' : '#fafafa',
                '& .MuiTableCell-head': {
                  fontWeight: 600,
                  fontSize: '0.75rem',
                  textTransform: 'uppercase',
                  letterSpacing: '0.05em',
                  color: 'text.secondary',
                  py: 1.5,
                },
              })}
          >
              <TableCell width={96}>ID</TableCell>
              <TableCell>Organization Name</TableCell>
              <TableCell width={210}>Created</TableCell>
              <TableCell width={210}>Last Updated</TableCell>
            </TableRow>
          </TableHead>

          <TableBody>
            {loading ? (
              Array.from({ length: Math.min(rowsPerPage, 5) }).map((_, index) => (
                <TableRow key={`skeleton-${index}`}>
                  <TableCell>
                    <Skeleton width={36} />
                  </TableCell>
                  <TableCell>
                    <Skeleton width="55%" />
                  </TableCell>
                  <TableCell>
                    <Skeleton width={130} />
                  </TableCell>
                  <TableCell>
                    <Skeleton width={130} />
                  </TableCell>
                </TableRow>
              ))
            ) : rows.length === 0 ? (
              <TableRow>
                <TableCell colSpan={4} align="center" sx={{ py: 8 }}>
                  <Typography variant="body2" fontWeight={500} color="text.primary">
                    No organizations found
                  </Typography>
                  <Typography variant="caption" color="text.secondary">
                    {search
                      ? 'Try adjusting your search query.'
                      : 'Create an organization to see it listed here.'}
                  </Typography>
                </TableCell>
              </TableRow>
            ) : (
              rows.map((org) => (
                <TableRow
                  key={org.id}
                  hover
                  sx={{
                    '&:last-child td': { borderBottom: 0 },
                    transition: 'background-color 150ms ease',
                  }}
                >
                  <TableCell>
                    <Typography
                      variant="body2"
                      color="text.secondary"
                      sx={{ fontVariantNumeric: 'tabular-nums' }}
                    >
                      #{org.id}
                    </Typography>
                  </TableCell>
                  <TableCell>
                    <Typography variant="body2" fontWeight={500}>
                      {org.name}
                    </Typography>
                  </TableCell>
                  <TableCell>
                    <Typography variant="body2" color="text.secondary">
                      {formatDate(org.created_at)}
                    </Typography>
                  </TableCell>
                  <TableCell>
                    <Typography variant="body2" color="text.secondary">
                      {formatDate(org.updated_at)}
                    </Typography>
                  </TableCell>
                </TableRow>
              ))
            )}
          </TableBody>
        </Table>
      </TableContainer>

      <TablePagination
        component="div"
        count={total}
        page={page}
        onPageChange={(_, nextPage) => setPage(nextPage)}
        rowsPerPage={rowsPerPage}
        onRowsPerPageChange={(event) => {
          setRowsPerPage(parseInt(event.target.value, 10));
          setPage(0);
        }}
        rowsPerPageOptions={[5, 10, 15, 25, 50]}
        sx={(theme) => ({
          borderTop: `1px solid ${theme.palette.divider}`,
        })}
      />
    </Paper>
  );
};

export default OrganizationsTable;