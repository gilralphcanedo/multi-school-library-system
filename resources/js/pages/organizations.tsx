import { useState } from 'react';
import { Head } from '@inertiajs/react';
import { Box, Container, InputAdornment, TextField, Typography } from '@mui/material';
import SearchIcon from '@mui/icons-material/Search';
import AppLayout from '@/layouts/app-layout';
import OrganizationsTable from '@/components/organizations/OrganizationsTable';
import { StarterKitMuiThemeProvider } from '@/theme/muiStarterKitTheme';

const Organizations = () => {
  const [search, setSearch] = useState('');

  return (
    <StarterKitMuiThemeProvider>
        <Container maxWidth="lg" sx={{ py: 4 }}>
          <Box
            sx={{
              display: 'flex',
              flexDirection: { xs: 'column', sm: 'row' },
              justifyContent: 'space-between',
              alignItems: { xs: 'stretch', sm: 'center' },
              gap: 2,
              mb: 3,
            }}
          >
            <Box>
              <Typography variant="h5" fontWeight={700}>
                Organizations
              </Typography>
              <Typography variant="body2" color="text.secondary">
                View and browse registered organizations
              </Typography>
            </Box>

            <TextField
              size="small"
              placeholder="Search organizations..."
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              sx={{ minWidth: { sm: 280 } }}
              slotProps={{
                input: {
                  startAdornment: (
                    <InputAdornment position="start">
                      <SearchIcon fontSize="small" color="action" />
                    </InputAdornment>
                  ),
                },
              }}
            />
          </Box>

          <OrganizationsTable search={search} />
        </Container>
    </StarterKitMuiThemeProvider>
  );
};

export default Organizations;